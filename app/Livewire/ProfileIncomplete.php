<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Services\ProfileApiService;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ProfileIncomplete extends Component
{
    #[Locked]
    public array $missingFields = [];

    public function mount(ProfileApiService $profileApi)
    {
        $this->missingFields = $profileApi->missingMandatoryFields();

        if ($this->missingFields === []) {
            return redirect()->route('frameworks');
        }
    }

    public function render()
    {
        return view('livewire.profile-incomplete')
            ->title(__('pages.profile-incomplete.title'));
    }
}
