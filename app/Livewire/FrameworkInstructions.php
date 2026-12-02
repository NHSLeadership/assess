<?php

namespace App\Livewire;

use App\Models\Assessment;
use App\Models\Framework;
use App\Traits\AssessmentHelperTrait;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Locked;
use Livewire\Component;

class FrameworkInstructions extends Component
{
    use AssessmentHelperTrait;

    #[Locked]
    public ?int $frameworkId = null;

    #[Locked]
    public ?int $assessmentId = null;

    public function mount(?int $frameworkId = null, ?int $assessmentId = null): void
    {
        $this->frameworkId = $frameworkId;
        $this->assessmentId = $assessmentId;

        // Redirect if not permitted to do an assessment for this framework now
        $this->redirectIfAssessmentNotPermitted($this->frameworkId, $this->assessmentId);

        $this->redirectIfInvalidAssessment($frameworkId, $assessmentId);

    }

    #[Computed]
    public function framework(): ?Framework
    {
        return $this->frameworkId
            ? Framework::find($this->frameworkId)
            : null;
    }

    #[Title('Instructions')]
    public function render(): \Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
    {
        return view('livewire.framework-instructions');
    }
}
