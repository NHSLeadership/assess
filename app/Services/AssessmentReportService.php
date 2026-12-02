<?php

namespace App\Services;

use App\Enums\Audience;
use App\Enums\RaterType;
use App\Enums\ResponseType;
use App\Models\Assessment;
use App\Models\AssessmentRater;
use App\Models\Framework;
use App\Models\Node;
use App\Models\Question;
use App\Models\Rater;
use App\Models\ScaleOption;
use App\Models\Signpost;
use Illuminate\Support\Collection;

class AssessmentReportService
{
    public array $barCharts = [];

    public string $chartBackgroundColor = '#ccdff1';

    public string $chartBorderColor = '#004281';

    private readonly ?Assessment $assessment;

    private readonly ?Collection $nodes;

    private readonly ?Rater $rater;

    private ?array $externalRaterIds = null;

    private ?int $selfRaterId = null;

    /** @var array<string, Collection> */
    private array $responsesByRaterType = [];

    private const MIN_GROUP_SIZE = 3;

    public function __construct(
        public int $frameworkId,
        public int $assessmentId,
        public ?int $raterId = null
    ) {

        $this->assessment = Assessment::with([
            'responses.question.node',
            'responses.scaleOption',
            'framework.variantAttributes.options',
        ])->findOrFail($assessmentId);

        $this->nodes = app(FrameworkTraversalService::class)
            ->orderedHierarchyNodes($frameworkId);

        $this->rater = Rater::with('assessments')
            ->where('subject_id', auth()->id())
            ->whereHas('assessments', fn ($q) => $q->where('assessments.id', $assessmentId))
            ->first();

    }

    public function framework(): ?Framework
    {
        return Framework::find($this->frameworkId);
    }

    public function nodes(): Collection
    {
        return $this->nodes;
    }

    public function assessment(): ?Assessment
    {
        return $this->assessment;
    }

    public function responses(): ?Collection
    {
        if ($this->raterId) {
            return $this->assessment->responses->where('rater_id', $this->raterId);
        }

        // Self report: only the self assessor's answers. Excluding current external raters isn't
        // enough, as removed raters' draft answers can remain on the assessment.
        return $this->assessment->responses
            ->where('rater_id', $this->selfRaterId());
    }

    /**
     * The self assessor's rater record: the oldest rater for the assessment owner (as used by Questions::selfRater()).
     */
    private function selfRaterId(): ?int
    {
        return $this->selfRaterId ??= Rater::query()
            ->where('subject_id', $this->assessment->user_id)
            ->orderBy('id')
            ->value('id');
    }

    private function externalRaterIds(): array
    {
        return $this->externalRaterIds ??= AssessmentRater::query()
            ->where('assessment_id', $this->assessmentId)
            ->pluck('rater_id')
            ->all();
    }

    public function scaleOptions(): array
    {
        return ScaleOption::orderBy('value')->pluck('label', 'value')->toArray();
    }

    public function rater(): ?Rater
    {
        return $this->rater;
    }

    public function variantAttributeLabel()
    {
        // @TODO: this currently assumes only one variant selection per assessment (stage)
        return $this->assessment()->variantSelections->first()->option->label ?? null;
    }

    /* ---------------------------------------------------------
       BAR CHART
    --------------------------------------------------------- */
    public function barChart(
        Node $node,
        bool $hasRaters = false
    ): ?array
    {
        $children = $this->nodes()
            ->where('parent_id', $node->id);

        if ($children->isEmpty()) {
            return null;
        }

        $include360 =
            $hasRaters &&
            Question::query()
                ->whereIn('node_id', $children->pluck('id'))
                ->whereHas('variants', function ($query): void {
                    $query->where('audience', Audience::Rater);
                })
                ->exists();

        $labels = [];
        $selfValues = [];

        $raterTypes = $this->raterTypes();

        $raterTypeValues = [];

        foreach ($children as $child) {

            $labels[] = $child->name;

            $selfValues[] = $this->averageForNode($child);

            foreach ($raterTypes as $type) {

                $responses = $this->responsesForRaterType($type);

                $raterTypeValues[$type->value][] =
                    $this->averageForNode(
                        $child,
                        $responses
                    );
            }
        }

        $datasets = [[
            'label' => 'Self',
            'data' => $selfValues,
            'backgroundColor' => $this->chartBackgroundColor,
            'borderColor' => $this->chartBorderColor,
            'borderWidth' => 1,
        ]];

        foreach ($raterTypes as $type) {

            $colour = $this->raterTypeColour($type);

            $data = $raterTypeValues[$type->value] ?? [];

            if (
                collect($data)
                    ->filter(fn ($value) => $value !== null)
                    ->isEmpty()
            ) {
                continue;
            }

            $datasets[] = [
                'label' => str_replace('_', ' ', $type->name),
                'data' => $data,
                'backgroundColor' => $colour['background'],
                'borderColor' => $colour['border'],
                'borderWidth' => 1,
            ];
        }

        return [
            'node_id' => $node->id,
            'id' => 'barChart_'.$node->id,
            'scaleOptions' => $this->scaleOptions(),
            'title' => $node->name,
            'description' => $node->description ?? '',
            'data' => [
                'labels' => $labels,
                'datasets' => $datasets,
            ],
            'options' => [
                'min' => 1,
                'max' => 5,
                'tickColor' => '#212b32',
                'legendLabelsColor' => '#212b32',
                'gridColor' => 'rgba(0,0,0,0.1)',
                'showLegend' => $include360,
            ],
        ];
    }

    /* ---------------------------------------------------------
       RADAR CHART
    --------------------------------------------------------- */

    /**
     * Generate a radar chart with one data point per standard
     */
    public function radarChart(
        bool $useScaleLabels = true,
        bool $hasRaters = false
    ): array {
        $labels = [];

        $selfValues = [];
        $raterTypes = $hasRaters ? $this->raterTypes() : collect();
        $raterTypeValues = [];

        $scaleOptions = $this->scaleOptions();
        $scaleOptionsModified = array_values($scaleOptions);

        foreach (
            $this->nodes()
                ->whereNotNull('parent_id')
                ->filter(fn ($n) => $n->children->count() > 0)
            as $standard
        ) {
            $labels[] = $this->wrapLabel($standard->name);

            $selfValues[] = $this->averageForNode($standard);

            foreach ($raterTypes as $type) {
                $raterTypeValues[$type->value][] = $this->averageForNode(
                    $standard,
                    $this->responsesForRaterType($type)->filter(fn ($response) => $response->scaleOption)
                );
            }
        }

        $datasets = [
            [
                'label' => 'Self',
                'data' => $selfValues,
                'backgroundColor' => 'transparent',
                'borderColor' => '#004281',
                'pointBackgroundColor' => '#004281',
                'borderWidth' => 3,
                'fill' => false,
            ],
        ];

        // One line per assessor type, matching the bar charts
        foreach ($raterTypes as $type) {
            $data = $raterTypeValues[$type->value] ?? [];

            if (collect($data)->filter(fn ($value) => $value !== null)->isEmpty()) {
                continue;
            }

            $colour = $this->raterTypeColour($type)['border'];

            $datasets[] = [
                'label' => str_replace('_', ' ', $type->name),
                'data' => $data,
                'backgroundColor' => 'transparent',
                'borderColor' => $colour,
                'pointBackgroundColor' => $colour,
                'borderWidth' => 3,
                'borderDash' => [8, 4],
                'fill' => false,
            ];
        }

        return [
            'data' => [
                'labels' => $labels,
                'datasets' => $datasets,
            ],
            'options' => [
                'min' => 1,
                'max' => 5,
                'tickColor' => '#212b32',
                'pointLabelsColor' => '#212b32',
                'legendLabelsColor' => '#212b32',
                'useScaleLabels' => $useScaleLabels,
                'tickLabels' => $scaleOptionsModified,
                'showLegend' => $hasRaters,

                'plugins' => [
                    'legend' => [
                        'display' => $hasRaters,
                    ],
                ],
            ],
        ];
    }

    /**
     * @return string[]
     */
    public function wrapLabel($label, $maxLength = 12): array
    {
        $words = explode(' ', (string) $label);
        $lines = [];
        $current = '';

        foreach ($words as $word) {
            if (strlen($current.$word) > $maxLength) {
                $lines[] = trim($current);
                $current = '';
            }
            $current .= $word.' ';
        }

        if (trim($current) !== '') {
            $lines[] = trim($current);
        }

        return $lines;
    }

    private function descendantNodesIncludingSelf(Node $node): Collection
    {
        $all = $this->nodes();

        $childrenMap = [];

        foreach ($all as $n) {
            $childrenMap[$n->parent_id ?? 0][] = $n;
        }

        $stack = [$node];

        $nodes = collect();

        while ($stack !== []) {

            /** @var Node $current */
            $current = array_pop($stack);

            $nodes->push($current);

            foreach ($childrenMap[$current->id] ?? [] as $child) {
                $stack[] = $child;
            }
        }

        return $nodes;
    }

    public function averageForNode(
        Node $node,
        ?Collection $responses = null
    ): ?float
    {
        $responses ??= $this->responses();

        $nodeIds = $this->descendantNodesIncludingSelf($node)
            ->pluck('id')
            ->toArray();

        $scaleResponses = $responses->filter(
            fn ($r): bool =>
                in_array($r->question->node_id, $nodeIds, true)
                && $r->question->response_type === ResponseType::TYPE_SCALE->value
        );

        if ($scaleResponses->isEmpty()) {
            return null;
        }

        return round(
            $scaleResponses->avg(
                fn ($r): int => (int) ($r->scaleOption->value ?? 0)
            ),
            1
        );
    }

    /**
     * @return Collection<int, RaterType>
     */
    private function raterTypes(): Collection
    {
        return AssessmentRater::query()
            ->where('assessment_id', $this->assessmentId)
            ->pluck('type')
            ->unique(fn (RaterType $type) => $type->value)
            ->sortBy(fn (RaterType $type) => array_search($type, RaterType::cases(), true))
            ->values();
    }

    /**
     * @return array{background: string, border: string}
     */
    private function raterTypeColour(RaterType $type): array
    {
        return match ($type) {
            RaterType::Manager => ['background' => '#dbeafe', 'border' => '#2563eb'],
            RaterType::Peer => ['background' => '#dcfce7', 'border' => '#16a34a'],
            RaterType::Report => ['background' => '#fef3c7', 'border' => '#d97706'],
            default => ['background' => '#e5e7eb', 'border' => '#6b7280'],
        };
    }

    private function responsesForRaterType(
        RaterType $type
    ): Collection
    {
        // Memoised: called for every node in the bar and radar charts
        return $this->responsesByRaterType[$type->value] ??= $this->assessment()
            ->responses
            ->whereIn(
                'rater_id',
                AssessmentRater::query()
                    ->where('assessment_id', $this->assessmentId)
                    ->where('type', $type)
                    ->pluck('rater_id')
            );
    }

    public function signpostsForNode(Node $node): array
    {
        $avg = $this->averageForNode($node);
        if ($avg === null) {
            return [];
        }

        $selectedOptionIds = $this->assessment()?->variantSelections() instanceof \Illuminate\Database\Eloquent\Relations\HasMany
            ? $this->assessment()->variantSelections()->pluck('framework_variant_option_id')->toArray()
            : [];

        $query = Signpost::query()
            ->where('node_id', $node->id)
            ->where('min_value', '<=', $avg)
            ->where('max_value', '>=', $avg)
            ->orderBy('min_value')
            ->orderBy('max_value');

        if (! empty($selectedOptionIds)) {
            $query->where(function ($q) use ($selectedOptionIds): void {
                $q->whereNull('framework_variant_option_id')
                    ->orWhereIn('framework_variant_option_id', $selectedOptionIds);
            });
        } else {
            $query->whereNull('framework_variant_option_id');
        }

        // return array of Signpost models for this specific node
        return $query->get()->all();
    }

    public function raterFeedbackByStandard(): Collection
    {
        $assessmentRaters = AssessmentRater::query()
            ->where('assessment_id', $this->assessmentId)
            ->with('group')
            ->get()
            ->keyBy('rater_id');

        $responses = $this->assessment()
            ->responses
            ->whereIn('rater_id', $this->externalRaterIds())
            ->loadMissing([
                'question.node',
                'scaleOption',
                'rater',
            ]);

        $nodesById = $this->nodes()->keyBy('id');

        // Feedback is reported per standard: leaf (competency) questions roll up to their parent.
        return $responses
            ->groupBy(function ($response) use ($nodesById) {
                $node = $nodesById->get($response->question?->node_id);

                return $node && $node->children->isEmpty() ? $node->parent_id : $node?->id;
            })
            ->map(function (Collection $standardResponses) use ($assessmentRaters) {

                $scoresByType = $standardResponses
                    ->filter(fn ($r) => $r->scaleOption)
                    ->groupBy(function ($response) use ($assessmentRaters) {

                        return $assessmentRaters
                            ->get($response->rater_id)
                            ?->type
                            ?->value
                            ?? RaterType::Other->value;
                    })
                    ->map(function (Collection $responses) {

                        return [
                            'rater_count' => $responses
                                ->pluck('rater_id')
                                ->unique()
                                ->count(),

                            'average' => round(
                                $responses->avg(
                                    fn ($response) => $response->scaleOption?->value
                                ),
                                1
                            ),
                        ];
                    });

                $groups = $standardResponses
                    ->filter(fn ($r) => $r->scaleOption)
                    ->groupBy(function ($response) use ($assessmentRaters) {

                        return $assessmentRaters
                            ->get($response->rater_id)
                            ?->group
                            ?->name;
                    })
                    ->filter(fn ($responses, $groupName) => filled($groupName))
                    ->filter(function (Collection $groupResponses) {

                        return $groupResponses
                                ->pluck('rater_id')
                                ->unique()
                                ->count() >= self::MIN_GROUP_SIZE;
                    })
                    ->map(function (Collection $groupResponses) {

                        return [
                            'rater_count' => $groupResponses
                                ->pluck('rater_id')
                                ->unique()
                                ->count(),

                            'average' => round(
                                $groupResponses->avg(
                                    fn ($response) => $response->scaleOption?->value
                                ),
                                1
                            ),
                        ];
                    });

                return [
                    'scores_by_type' => $scoresByType,
                    'groups' => $groups,
                ];
            });
    }

    /**
     * External assessor comments keyed by the node the question belongs to (competency).
     * Hidden unless APP_SHOW_RATER_COMMENTS is enabled and all external assessors have submitted.
     */
    public function raterCommentsByNode(): Collection
    {
        // Never expose draft comments: only once every external assessor has submitted
        if (! config('app.show_rater_comments') || ! $this->assessment()->reportAvailable()) {
            return collect();
        }

        return $this->assessment()
            ->responses
            ->whereIn('rater_id', $this->externalRaterIds())
            ->loadMissing('question')
            ->filter(fn ($response) => filled($response->textarea))
            ->groupBy(fn ($response) => $response->question?->node_id)
            ->map(fn (Collection $responses) => $responses->pluck('textarea')->shuffle()->values());
    }

    public function averageRaterScoreForStandard(Node $standard): ?float
    {
        $responses = $this->assessment()
            ->responses
            ->whereIn('rater_id', $this->externalRaterIds())
            ->filter(fn ($response) => $response->scaleOption);

        return $this->averageForNode($standard, $responses);
    }

    private function childNodesHaveRaterQuestions(Node $node): bool
    {
        $childIds = $this->nodes()
            ->where('parent_id', $node->id)
            ->pluck('id');

        if ($childIds->isEmpty()) {
            return false;
        }

        return Question::query()
            ->whereIn('node_id', $childIds)
            ->whereHas('variants', function ($query): void {
                $query->where('audience', Audience::Rater);
            })
            ->exists();
    }

    public function scoreLabel(?float $score): ?string
    {
        if ($score === null) {
            return null;
        }

        $labels = array_values($this->scaleOptions());

        $lower = (int) floor($score);
        $upper = (int) ceil($score);

        if ($lower === $upper) {
            return $labels[$lower - 1] ?? null;
        }

        $decimal = $score - $lower;

        $lowerLabel = $labels[$lower - 1] ?? null;
        $upperLabel = $labels[$upper - 1] ?? null;

        return match (true) {
            $decimal <= 0.3 => "Above {$lowerLabel}",
            $decimal >= 0.7 => "Below {$upperLabel}",
            default => "Between {$lowerLabel} and {$upperLabel}",
        };
    }
}
