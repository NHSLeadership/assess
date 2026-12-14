<?php

namespace App\Livewire;

use App\Models\Assessment;
use App\Models\AssessmentRater;
use App\Models\Framework;
use App\Models\Node;
use App\Models\Rater;
use App\Notifications\AssessmentCompleted;
use App\Notifications\RaterFeedbackSubmitted;
use App\Services\FrameworkTraversalService;
use App\Traits\AssessmentHelperTrait;
use App\Traits\UserTrait;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportRedirects\Redirector;

class Summary extends Component
{
    use AssessmentHelperTrait;
    use UserTrait;

    #[Locked]
    public ?int $frameworkId = null;

    #[Locked]
    public ?int $assessmentId = null;
    #[Locked]
    public ?int $raterId = null;

    public ?int $requiredCount = null;

    public ?int $answeredRequiredCount = null;

    public function mount($frameworkId = null, $assessmentId = null, $raterId = null): void
    {
        $this->frameworkId = (int) $frameworkId;
        $this->assessmentId = (int) $assessmentId;
        $this->raterId = (int) $raterId;
    }

    #[Computed]
    public function framework(): ?Framework
    {
        if ($this->frameworkId === null || $this->frameworkId === 0) {
            return null;
        }

        return Framework::find($this->frameworkId);
    }

    #[Computed]
    public function frameworks(): Collection
    {
        return Framework::all();
    }

    public function continueAssessment(): RedirectResponse|\Illuminate\Routing\Redirector
    {
        $node = $this->getAssessmentResumeNode($this->assessmentId);
        if ($node instanceof \App\Models\Node) {
            // There are unanswered questions, so we should resume there
            if (!empty($this->raterId)) {
                $url = URL::signedRoute('assessment-rater', [
                    'assessmentId' => $this->assessmentId,
                    'raterId' => $this->raterId,
                ]);

                $separator = str_contains($url, '?') ? '&' : '?';
                $url .= $separator . 'nodeId=' . $node->id . '&action=edit';

                return redirect($url);
            }

            return redirect()->route('questions', [
                'assessmentId' => $this->assessmentId,
                'raterId' => $this->raterId ?? 0,
                'nodeId' => $node->id,
            ]);
        }

        return redirect()->route('frameworks');
    }

    #[Computed]
    public function nodes(): ?Collection
    {
        if ($this->frameworkId === null || $this->frameworkId === 0) {
            return collect();
        }

        $nodes = app(FrameworkTraversalService::class)
            ->orderedHierarchyNodes((int) $this->frameworkId);

        return $nodes
            ->filter(fn (Node $node) => $this->nodeHasVisibleQuestions($node))
            ->values();
    }

    /**
     * Nodes flagged with show_after_children have their questions shown
     * after their last displayed descendant. Returns a map of that descendant's
     * id to the deferred nodes, innermost first.
     *
     * @return array<int, list<Node>>
     */
    #[Computed]
    public function deferredQuestionNodes(): array
    {
        $nodes = $this->nodes()?->values() ?? collect();

        if ($nodes->doesntContain(fn (Node $node) => $node->show_after_children)) {
            return [];
        }

        $parentIds = Node::where('framework_id', $this->frameworkId)->pluck('parent_id', 'id');

        $isDescendant = function (int $id, int $ancestorId) use ($parentIds): bool {
            while (($id = $parentIds[$id] ?? null) !== null) {
                if ($id === $ancestorId) {
                    return true;
                }
            }

            return false;
        };

        $deferred = [];

        foreach ($nodes as $index => $node) {
            if (! $node->show_after_children) {
                continue;
            }

            // Nodes are in depth-first order, so descendants directly follow their ancestor.
            $lastDescendant = null;
            for ($i = $index + 1; $i < $nodes->count() && $isDescendant($nodes[$i]->id, $node->id); $i++) {
                $lastDescendant = $nodes[$i];
            }

            if ($lastDescendant !== null) {
                $deferred[$lastDescendant->id] ??= [];
                array_unshift($deferred[$lastDescendant->id], $node);
            }
        }

        return $deferred;
    }

    protected function nodeHasVisibleQuestions(Node $node): bool
    {
        $resolvedTexts = $this->resolvedQuestionTexts;

        $questionIds = $node->questions->pluck('id');

        return $questionIds->contains(
            fn ($id) => array_key_exists($id, $resolvedTexts)
        );
    }

    #[Computed]
    public function resolvedQuestionTexts(): array
    {
        return \App\Services\QuestionTextResolver::optionsFor(
            $this->assessment(),
            AssessmentRater::where('assessment_id', $this->assessment()->id)->where('rater_id', $this->raterId)->first() ?? null
        );
    }

    #[Computed]
    public function responses(): ?Collection
    {
        $assessment = $this->assessment();

        if (!$assessment) {
            return null;
        }

        if (!empty($this->raterId)) {

            return $assessment->responses()
                ->where('rater_id', $this->raterId)
                ->get();
        }

        return $assessment->responses()->get();
    }

    /**
     * Redirect to edit answers for a specific node
     */
    public function editAnswer($nodeId)
    {
        if (! is_numeric($nodeId)) {
            return null;
        }

        if (!empty($this->raterId)) {
            $url = URL::signedRoute('assessment-rater', [
                'assessmentId' => $this->assessmentId,
                'raterId' => $this->raterId,
            ]);

            $separator = str_contains($url, '?') ? '&' : '?';

            $url .= $separator . 'nodeId=' . $nodeId . '&action=edit';
            return redirect($url);
        }

        return redirect()->route('questions', [
            'assessmentId' => $this->assessmentId,
            'nodeId' => $nodeId,
            'action' => 'edit',
        ]);
    }

    public function confirmSubmit(): RedirectResponse|Redirector|null
    {
        try {
            $assessment = $this->assessment();

            if (!$assessment instanceof \App\Models\Assessment) {
                session()->flash('error', __('alerts.errors.assessment-not-found'));
                $this->dispatch('scroll-to-top');
                return null;
            }

            if (!empty($this->raterId)) {

                $rater = $assessment->raters()
                    ->where('raters.id', $this->raterId)
                    ->firstOrFail();

                if (!is_null($rater->pivot->submitted_at)) {
                    session()->flash('error', __('alerts.errors.assessment-already-submitted'));
                    $this->dispatch('scroll-to-top');
                    return null;
                }

                $assessment->raters()->updateExistingPivot($this->raterId, [
                    'submitted_at' => now(),
                ]);

                // Notify the subject that a rater has submitted their feedback
                $this->notifySubjectOfRaterSubmission($assessment);

                $url = URL::signedRoute('assessment-rater-completed', [
                    'assessmentId' => $assessment->id,
                    'raterId' => $this->raterId
                ]);
                return redirect()->to($url);

            } else {
                if (!is_null($assessment->submitted_at)) {
                    session()->flash('error', __('alerts.errors.assessment-already-submitted'));
                    $this->dispatch('scroll-to-top');
                    return null;
                }

                $assessment->update([
                    'submitted_at' => now(),
                ]);

                // Notify the subject that they have completed their assessment
                $this->notifySubjectOfAssessmentSubmission($assessment);
            }

            return redirect()->route('assessment-completed', [
                'assessmentId' => $assessment->id
            ]);

        } catch (\Throwable $e) {
            report($e);
            session()->flash('error', $e->getMessage());
            $this->dispatch('scroll-to-top');

            return null;
        }
    }

    protected function notifySubjectOfAssessmentSubmission(
        Assessment $assessment
    ): void {
        try {
            $subject = Rater::query()
                ->where('subject_id', $assessment->user_id)
                ->orderBy('id')
                ->first();

            if (! $subject || blank($subject->email)) {
                logger()->warning('Assessment completion email not sent', [
                    'assessment_id' => $assessment->id,
                    'subject_id' => $assessment->user_id,
                    'subject_found' => (bool) $subject,
                    'email_present' => filled($subject?->email),
                ]);

                return;
            }

            Notification::route('mail', $subject->email)
                ->notify(
                    new AssessmentCompleted(
                        assessment: $assessment,
                        subject: $subject,
                    )
                );
        } catch (\Throwable $e) {
            report($e);
        }
    }

    #[Computed]
    public function assessmentSubmitted(): bool
    {
        $assessment = $this->assessment();

        if (!empty($this->raterId)) {

            $rater = $assessment->raters()
                ->where('raters.id', $this->raterId)
                ->firstOrFail();

            return !empty($rater->pivot->submitted_at);
        }

        return (bool) $assessment->submitted_at;
    }

    #[Computed]
    public function rater()
    {
        if ($this->assessmentId === null || $this->assessmentId === 0 || empty($this->user()?->user_id)) {
            return null;
        }

        return Rater::where('subject_id', $this->user()?->user_id)
            ->whereHas('assessments', function ($q): void {
                $q->where('assessments.id', $this->assessmentId);
            })
            ->first();
    }

    public function viewReport()
    {
        if (!empty($this->raterId)) {
            $url = URL::signedRoute('assessment-rater-report', [
                'frameworkId' => $this->frameworkId,
                'assessmentId' => $this->assessmentId,
                'raterId' => $this->raterId,
            ]);
            return redirect($url);
        } else {
            return redirect()->route('assessment-report', [
                'frameworkId' => $this->frameworkId,
                'assessmentId' => $this->assessmentId,
            ]);
        }
    }

    #[Computed]
    public function requiredCount()
    {
        if (!empty($this->raterId)) {
            return $this->assessment?->framework
                ->questions()->with('variants')
                ->whereHas('variants', function ($query): void {
                    $query->where('audience', 'rater');
                })
                ->count();
        }

        return $this->assessment?->framework
            ->questions()
            ->where('required', 1)
            ->count();
    }

    #[Computed]
    public function answeredRequiredCount()
    {
        return $this->responses
            ->filter(fn ($r) => $r->question?->required)
            ->count();
    }

    protected function notifySubjectOfRaterSubmission(
        Assessment $assessment
    ): void {
        try {
            $subject = Rater::query()
                ->where('subject_id', $assessment->user_id)
                ->orderBy('id')
                ->first();

            if (! $subject || blank($subject->email)) {
                logger()->warning('Rater feedback email not sent', [
                    'assessment_id' => $assessment->id,
                    'subject_id' => $assessment->user_id,
                    'subject_found' => (bool) $subject,
                    'email_present' => filled($subject?->email),
                ]);

                return;
            }

            Notification::route('mail', $subject->email)
                ->notify(
                    new RaterFeedbackSubmitted(
                        assessment: $assessment,
                    )
                );
        } catch (\Throwable $e) {
            report($e);
        }
    }

    #[Title('Assessment summary')]
    public function render(): \Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
    {
        return view('livewire.summary', [
            'title' => 'Areas',
        ]);
    }

}
