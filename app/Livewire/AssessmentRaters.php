<?php

namespace App\Livewire;

use App\Models\AssessmentRater;
use App\Models\Rater;
use App\Services\RaterInvitationService;
use App\Traits\AssessmentHelperTrait;
use App\Traits\UserTrait;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Illuminate\Support\Facades\Log;
use Throwable;

class AssessmentRaters extends Component
{
    use AssessmentHelperTrait;
    use UserTrait;

    #[Locked]
    public ?int $assessmentId = null;
    public ?int $pendingDetachId = null;
    public ?string $source = null;

    public function mount($assessmentId): void
    {
        //@TODO Remove abort statement once 360 is live
        abort_unless(
            app()->runningUnitTests()
            || $this->user()->can('assess:360'),
            404
        );

        $this->assessmentId = $assessmentId;
        if ($this->assessment?->user_id !== $this->user()?->user_id) {
            abort(404);
        }
        $this->source = request('source');
    }

    public function askDetach(int $id): void
    {
        $this->pendingDetachId = $id;
    }

    public function cancelDetach(): void
    {
        $this->pendingDetachId = null;
    }

    public function confirmDetach(): void
    {
        $id = $this->pendingDetachId;

        if (! $id) {
            return;
        }

        try {
            $assessmentRater = AssessmentRater::findOrFail($id);

            if (
                $assessmentRater->assessment?->user_id
                !== $this->user()?->user_id
            ) {
                session()->flash('error', [
                    'heading' => __('Unable to remove rater'),
                    'message' => __('You cannot remove this rater.'),
                ]);

                return;
            }

            if ($assessmentRater->submitted_at !== null) {
                session()->flash('error', [
                    'heading' => __('Unable to remove rater'),
                    'message' => __(
                        'A rater cannot be removed after submitting their feedback.'
                    ),
                ]);

                return;
            }

            $rater = $assessmentRater->rater;

            $assessmentRater->delete();

            if (
                $rater
                && ! AssessmentRater::query()
                    ->where('rater_id', $rater->id)
                    ->exists()
            ) {
                $rater->delete();
            }

            session()->flash('success', [
                'heading' => __('Rater removed'),
                'message' => __('Rater removed successfully.'),
            ]);
        } catch (Throwable $e) {
            Log::error('Error removing rater', [
                'assessment_id' => $this->assessmentId,
                'assessment_rater_id' => $id,
                'message' => $e->getMessage(),
                'exception' => $e,
            ]);

            session()->flash('error', [
                'heading' => __('Unable to remove rater'),
                'message' => __('Failed to remove the rater. Please try again.'),
            ]);
        } finally {
            $this->pendingDetachId = null;
        }
    }

    public function addNewRater()
    {
        $this->redirect(route('create-rater', [
            'assessmentId' => $this->assessmentId,
            'source' => $this->source,
        ]));
    }

    public function selectExistingRater()
    {
        $this->redirect(route('select-rater', [
            'assessmentId' => $this->assessmentId,
        ]));
    }

    public function editAssessmentRater(int $id): void
    {
        $assessmentRater = AssessmentRater::query()
            ->whereKey($id)
            ->where('assessment_id', $this->assessmentId)
            ->firstOrFail();

        if ($assessmentRater->submitted_at) {
            session()->flash(
                'error',
                __('Completed raters cannot be edited.')
            );

            $this->dispatch('scroll-to-top');

            return;
        }

        $this->redirect(route('edit-rater', [
            'assessmentRaterId' => $assessmentRater->id,
            'source' => $this->source,
        ]));
    }

    public function inviteRater(int $raterId): void
    {
        try {
            $rater = Rater::query()
                ->whereKey($raterId)
                ->whereHas('assessments', fn ($q) => $q->where('assessments.id', $this->assessmentId))
                ->firstOrFail();

            app(RaterInvitationService::class)
                ->send($this->assessment, $rater);

            session()->flash('success', [
                'heading' => __('New invitation sent'),
                'message' => __('messages.rater_invited', [
                    'email' => $rater->email,
                ]),
            ]);

        } catch (Throwable $e) {
            Log::error('Error sending rater invitation', [
                'assessment_id' => $this->assessmentId,
                'rater_id' => $raterId,
                'message' => $e->getMessage(),
                'exception' => $e,
            ]);

            session()->flash('error', [
                'heading' => __('Invitation failed'),
                'message' => __('Unable to send the invitation. Please try again.'),
            ]);
        }
    }

    public function goToQuestions(): void
    {
        $this->redirect(
            route('questions',
                [
                    'assessmentId' => $this->assessmentId,
                    'nodeId' => null,
                ]
            )
        );
    }

    public function goToVariantSelection(): void
    {
        $this->redirect(
            route(
                'variants',
                [
                    'frameworkId' => $this->assessment()?->framework->id,
                    'assessmentId' => $this->assessmentId,
                    'back' => 1,
                ]
            )
        );
    }

    public function render(): \Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
    {
        return view('livewire.assessment-raters')
            ->title(__('pages.raters.title'));
    }

}
