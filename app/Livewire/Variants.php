<?php

namespace App\Livewire;

use App\Models\Assessment;
use App\Models\AssessmentRater;
use App\Models\Framework;
use App\Models\Rater;
use App\Services\UserAssessmentVariantSelectionService;
use App\Traits\AssessmentHelperTrait;
use App\Traits\UserTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use App\Traits\HasPageTitle;

class Variants extends Component
{
    use AssessmentHelperTrait;
    use UserTrait;
    use HasPageTitle;

    #[Locked]
    public ?string $frameworkId = null;

    #[Locked]
    public ?string $assessmentId = null;

    public ?array $data = null;

    public ?string $back = null;

    protected ?AssessmentRater $cachedAssessmentRater = null;

    public function mount(?string $frameworkId = null, ?string $assessmentId = null)
    {
        $this->frameworkId = $frameworkId;
        $this->assessmentId = $assessmentId;

        // Validate frameworkId
        if (
            !isset($this->frameworkId) || in_array($this->frameworkId, [null, '', '0'], true) ||
            ! is_numeric($this->frameworkId) ||
            ! Framework::whereKey((int) $this->frameworkId)->exists()
        ) {
            return redirect()->route('frameworks');
        }

        // Validate assessmentId
        if (
            !in_array($this->assessmentId, [null, '', '0'], true) &&
            (! is_numeric($this->assessmentId) ||
            ! Assessment::whereKey($this->assessmentId)->exists())
        ) {
            return redirect()->route('frameworks');
        }

        // Redirect if not permitted to do an assessment for this framework now
        $this->redirectIfAssessmentNotPermitted($this->frameworkId, $this->assessmentId);

        // Redirect to summary if already submitted assessment
        $this->redirectIfSubmittedOrFinished($this->assessment(), $this->frameworkId, $this->back);

        if (! empty($this->assessmentId) && ! $this->back) {
            $node = $this->getAssessmentResumeNode($this->assessmentId);
            if ($node instanceof \App\Models\Node) {
                // There are answered questions, so we should resume there
                $this->redirect(route('questions', [
                    'assessmentId' => $this->assessmentId,
                    'nodeId' => $node?->id,
                ]));
            }
        }

        $this->data = $this->variantSelections()?->toArray();

        $variants = $this->frameworks()?->variantAttributes;
        if ($variants?->isNotEmpty()) {
            $this->pageTitle = $variants
                ->pluck('label')
                ->implode(' | ');
        }
    }

    #[Computed]
    public function framework(): ?Framework
    {
        if (!isset($this->frameworkId) || in_array($this->frameworkId, [null, '', '0'], true)) {
            $framework = Framework::first();
            $this->frameworkId = $framework->id;

            return $framework;
        }

        return Framework::find($this->frameworkId);
    }

    #[Computed]
    public function attributes(): ?Collection
    {
        if (!isset($this->frameworkId) || in_array($this->frameworkId, [null, '', '0'], true) || ! is_numeric($this->frameworkId)) {
            return null;
        }

        return Framework::find($this->frameworkId)->variantAttributes()->get();
    }

    #[Computed]
    public function frameworks(): Model|\Illuminate\Database\Eloquent\Collection|Framework|null
    {
        return Framework::with(['variantAttributes.options'])->find($this->frameworkId);
    }

    #[Computed]
    public function variantSelections(): ?Collection
    {
        if (in_array($this->assessmentId, [null, '', '0'], true)) {
            return Collection::empty();
        }

        return $this->user()->assessments()->where('id', $this->assessmentId)?->first()
            ?->variantSelections->pluck('framework_variant_option_id', 'attribute.key');
    }

    public function store(): void
    {
        $attributes = $this->attributes()?->keyBy('key');
        if (! $this->validateVariants($attributes)) {
            return;
        }

        if (in_array($this->assessmentId, [null, '', '0'], true)) {
            $this->assessmentId = $this->initialiseAssessment();
        } else {
            abort_unless(
                $this->user()?->assessments()
                    ->whereKey($this->assessmentId)
                    ->whereNull('submitted_at')
                    ->exists(),
                404
            );
        }
        if ($this->assessmentId) {
            $attributes = $this->attributes()?->keyBy('key');
            foreach ($this->data as $key => $value) {
                if (isset($attributes[$key])) {
                    UserAssessmentVariantSelectionService::updateOrCreate($value, $attributes[$key], $this->assessmentId);
                }
            }

            if ($this->user()?->can('assess:360')) {
                $this->redirect(
                    route('assessment-raters',
                        [
                            'frameworkId' => $this->frameworkId,
                            'assessmentId' => $this->assessmentId,
                            'source' => 'variants'
                        ]
                    )
                );
            } else {
                $this->redirect(
                    route('questions',
                        [
                            'assessmentId' => $this->assessmentId,
                            'nodeId' => null,
                        ]
                    )
                );
            }

        } else {
            $this->dispatch(
                'alert',
                type: 'error',
                message: __('alerts.errors.assessment-initialise'),
            );
        }
    }

    public function validateVariants($attributes)
    {
        $this->resetErrorBag();
        $input = $this->data;
        foreach ($attributes as $key => $attribute) {

            // Check if user submitted this key
            if (! array_key_exists($key, $input) || empty($input[$key])) {
                $this->addError('data.'.$key, "The {$attribute->label} field is required.");
            }
        }

        return $this->getErrorBag()->isEmpty();
    }

    public function initialiseAssessment(): string|null|false
    {
        try {
            DB::transaction(function (): void {

                $user = $this->user();

                // Create the assessment
                $assessment = Assessment::create([
                    'framework_id' => $this->frameworkId,
                    'user_id' => $user->user_id,
                ]);
                $this->assessmentId = $assessment->id;

                // Ensure a self rater record exists for this subject; update the oldest record if found
                $selfRater = Rater::where('subject_id', $user->user_id)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->first();
                if ($selfRater) {
                    $selfRater->update([
                        'name' => $user->name,
                        'email' => $user->email,
                    ]);
                } else {
                    Rater::create([
                        'subject_id' => $user->user_id,
                        'name' => $user->name,
                        'email' => $user->email,
                    ]);
                }

            }, 3); // retry count for deadlocks.

            return $this->assessmentId ?? null;
        } catch (\Throwable $e) {
            report($e); // log the error for debugging
            $this->dispatch(
                'alert',
                type: 'error',
                message: __('alerts.errors.assessment-initialise'),
            );

            return false;
        }
    }

    public function goPrevious()
    {
        return redirect()->route('instructions', [
            'frameworkId' => $this->frameworkId,
            'assessmentId' => $this->assessmentId,
        ]);
    }

    public function title(): string
    {
        $variants = $this->frameworks()?->variantAttributes;

        if ($variants && $variants->isNotEmpty()) {
            return $variants->pluck('label')->implode(' | ');
        }

        return 'Variant selection';
    }

    public function render(): \Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
    {
        return view('livewire.variants')
            ->title($this->title());
    }
}
