<?php

namespace App\Livewire;

use App\Enums\RetentionAction;
use App\Enums\RetentionActorType;
use App\Enums\RetentionReason;
use App\Models\Assessment;
use App\Models\Framework;
use App\Models\Rater;
use App\Models\RetentionEvent;
use App\Services\QuestionTextResolver;
use App\Settings\Retention;
use App\Traits\AssessmentHelperTrait;
use App\Traits\UserTrait;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Illuminate\Support\Facades\Log;
use Throwable;

class Frameworks extends Component
{
    use AssessmentHelperTrait;
    use UserTrait;

    public ?int $frameworkId = null;

    #[Locked]
    public ?int $pendingDeleteId = null;

    public function mount(): void
    {
        // Set default framework if none selected
        if ($this->frameworkId === null || $this->frameworkId === 0) {
            $framework = Framework::first();

            if ($framework) {
                $this->frameworkId = $framework->id;
            }

        }
    }

    /**
     * Check if the current framework has any variant attributes
     */
    public function hasVariantAttributes(): bool
    {
        return $this->framework?->variantAttributes?->isNotEmpty() ?? false;
    }

    public function retainExpiringAssessments(): void
    {
        $expiring = $this->assessments()
            ->filter(fn ($assessment) => $assessment->isWithinExpiryWarningWindow());

        if ($expiring->isEmpty()) {
            return;
        }

        $years = app(Retention::class)->retention_years;

        foreach ($expiring as $assessment) {
            RetentionEvent::create([
                'owner' => (string) $assessment->user_id,
                'subject_type' => 'Assessment',
                'subject_id'   => $assessment->id,
                'action'       => RetentionAction::Extend,
                'reason'       => RetentionReason::UserAction,
                'actor_type'   => RetentionActorType::User,
                'actor_id'     => $this->user()?->user_id,
                'metadata'     => [
                    'old_last_update' => $assessment->effectiveLastUpdatedAt()->toDateString(),
                    'new_last_update' => now()->toDateString(),
                    'extension_period' => $years . ' ' . \Illuminate\Support\Str::plural('year', $years),
                ],
            ]);

            $expiring->each->touch();
        }

        session()->flash(
            'success',[
                'message' => __('Expiring assessments have been kept for another :count :unit.', [
                    'count' => $years,
                    'unit'  => \Illuminate\Support\Str::plural('year', $years),
                ]),
                'heading' => __('Expiring assessments'),
            ]
        );
    }

    public function askDelete(int $id): void
    {
        $this->pendingDeleteId = $this->user()->assessments()->whereKey($id)->value('id');
    }

    public function cancelDelete(): void
    {
        $this->pendingDeleteId = null;
    }

    public function confirmDelete(): void
    {
        $id = $this->pendingDeleteId;
        if (! $id) {
            return;
        }

        try {
            $assessment = $this->user()->assessments()->whereKey($id)->firstOrFail();
            $assessment->delete();
            session()->flash('success', [
                'heading' => __('Assessment deleted'),
                'message' => __('alerts.success.deleted'),
            ]);
        } catch (Throwable $e) {
            Log::error('Error deleting assessment', [
                'assessment_id' => $id,
                'message' => $e->getMessage(),
                'exception' => $e,
            ]);
            session()->flash('error', __('Failed to delete assessment. Please try again.'));
        } finally {
            $this->pendingDeleteId = null;
        }
    }

    #[Computed]
    public function framework(): ?Framework
    {
        return Framework::with('variantAttributes')->find($this->frameworkId);
    }

    #[Computed]
    public function frameworks(): ?Collection
    {
        return Framework::all();
    }

    #[Computed]
    public function assessments(): ?Collection
    {

        return $this->user()
            ->assessments()
            ->where('framework_id', $this->frameworkId)
            ->addSelect([
                'last_response_at' => DB::table('responses')
                    ->selectRaw('MAX(updated_at)')
                    ->whereColumn('assessment_id', 'assessments.id'),
            ])
            ->orderByDesc('last_response_at')
            ->with('framework')
            ->with('framework.questions')
            ->with('responses')
            ->with('variantSelections.option')
            ->get();
    }

    /**
     * Display the most relevant date for an assessment
     */
    public function displayAssessmentDate($assessment, bool $useAmPm = false, bool $showTime = false): string
    {
        try {
            if (! $assessment) {
                return 'Not available';
            }

            $date = $assessment->effectiveLastUpdatedAt();

            if ($date === null) {
                return 'Not available';
            }

            $date = $date instanceof Carbon ? $date : Carbon::parse($date);

            $format = 'j F Y';
            if ($showTime) {
                $format .= $useAmPm ? ', g:i a' : ', H:i';
            }

            return $date->format($format);
        } catch (\Throwable) {
            return 'Not available';
        }
    }

    /**
     * Calculate the percentage of questions answered in a step
     */
    public function displayProgress(?Assessment $assessment): string
    {
        if (!$assessment instanceof \App\Models\Assessment) {
            return 'Not available';
        }

        // Count only ACTIVE questions in the framework
        $total = count(
            QuestionTextResolver::optionsFor($assessment, null)
        );

        if ($total <= 0) {
            return 'Not available';
        }

        $selfRaterId = Rater::query()
            ->where('subject_id', $assessment->user_id)
            ->orderBy('id')
            ->value('id');

        // Count only responses that belong to ACTIVE questions
        $answered = $selfRaterId
            ? $assessment->responses()
                ->where('rater_id', $selfRaterId)
                ->whereHas('question', fn ($q) => $q->where('active', true))
                ->count()
            : 0;

        $percentage = (int) round(($answered / $total) * 100);

        return sprintf('%d/%d (%d%%)', $answered, $total, $percentage);
    }

    /**
     * Get assessments for the current framework, or empty collection if no framework
     */
    public function frameworkAssessments(): Collection
    {
        if (!$this->framework) {
            return collect();
        }
        return $this->assessments ?? collect();
    }

    /**
     * Get the variant attribute label for the table header
     */
    public function getVariantAttributeHeaderLabel(): ?string
    {
        return $this->framework?->variantAttributes?->first()?->label;
    }

    /**
     * Get the variant attribute label for an assessment
     */
    public function getVariantAttributeLabel(Assessment $assessment): string
    {
        try {
            $headerAttribute = $this->framework?->variantAttributes?->first();
            if (!$headerAttribute) {
                return '';
            }
            return $assessment->variantSelections
                ->firstWhere('framework_variant_attribute_id', $headerAttribute->id)
                ?->option?->label ?? '';
        } catch (\Throwable $e) {
            Log::error('Error getting variant attribute label', [
                'assessment_id' => $assessment->id,
                'message' => $e->getMessage(),
                'exception' => $e,
            ]);
            return '';
        }
    }

    /**
     * Get the display name for assessment type
     */
    public function getAssessmentTypeDisplay(Assessment $assessment): string
    {
        $hasRaters = $assessment->relationLoaded('raters')
            ? $assessment->raters->isNotEmpty()
            : $assessment->raters()->exists();
        return $hasRaters ? '360 assessment' : 'Self assessment';
    }

    /**
     * Get status tag data for an assessment
     * Returns array with 'class', 'text', 'subtitle' keys
     */
    public function getAssessmentStatusTag(Assessment $assessment): array
    {
        $selfRaterId = Rater::query()
            ->where('subject_id', $assessment->user_id)
            ->orderBy('id')
            ->first()?->id;
        $requiredResponsesCount = $this->responsesCount($assessment->id, $selfRaterId, true);
        $requiredQuestionsCount = $this->requiredQuestionsCount($assessment, $selfRaterId);

        if ($assessment->isWithinExpiryWarningWindow()) {
            return [
                'class' => 'nhsuk-tag--yellow',
                'text' => __('Expiring'),
                'subtitle' => __('Deletes on :date', ['date' => $assessment->expiresAt()->format('j F Y')]),
            ];
        }

        if (empty($assessment->submitted_at)) {
            if ($assessment->responses?->isEmpty()) {
                return [
                    'class' => 'nhsuk-tag--red',
                    'text' => __('Not started'),
                    'subtitle' => null,
                ];
            } elseif ($requiredResponsesCount == $requiredQuestionsCount) {
                return [
                    'class' => 'nhsuk-tag--orange',
                    'text' => __('Ready'),
                    'subtitle' => null,
                ];
            } else {
                return [
                    'class' => 'nhsuk-tag--blue',
                    'text' => __('Started'),
                    'subtitle' => null,
                ];
            }
        }

        return [
            'class' => 'nhsuk-tag--green',
            'text' => __('Completed'),
            'subtitle' => null,
        ];
    }

    public function render(): \Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
    {
        return view('livewire.frameworks')
            ->title(__('pages.frameworks.title'));
    }

    public function startNewAssessment(): void
    {
        $months = (int) config('app.assessment_min_interval_months');
        $latest = $this->getLatestAssessmentForFramework($this->frameworkId);

        // No assessments at all → allowed
        if (!$latest instanceof \App\Models\Assessment) {
            $this->redirect(route('instructions', [
                'frameworkId' => $this->frameworkId,
            ]));

            return;
        }

        // Draft exists → block
        if (is_null($latest->submitted_at)) {
            session()->flash('error', __('alerts.errors.assessment-in-progress'));
            session()->flash('error-title', __('alerts.errors.assessment-in-progress-title'));

            return;
        }

        // Completed assessment → check cooldown
        $cooldownEnds = $latest->submitted_at->clone()->addMonths($months);

        if ($cooldownEnds->isFuture()) {
            session()->flash('error', __('alerts.errors.assessment-not-permitted-now', [
                'months' => $months,
                'newDate' => $cooldownEnds->format('j F Y'),
            ]));
            session()->flash('error-title', __('alerts.errors.assessment-not-permitted-now-title'));

            return;
        }

        // Completed and cooldown passed → allowed
        $this->redirect(route('instructions', [
            'frameworkId' => $this->frameworkId,
        ]));
    }
}
