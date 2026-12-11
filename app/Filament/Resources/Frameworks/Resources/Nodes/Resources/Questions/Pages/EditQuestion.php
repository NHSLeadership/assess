<?php

namespace App\Filament\Resources\Frameworks\Resources\Nodes\Resources\Questions\Pages;

use App\Enums\ResponseType;
use App\Filament\Resources\Frameworks\Resources\Nodes\Resources\Questions\QuestionResource;
use App\Models\Question;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditQuestion extends EditRecord
{
    protected static string $resource = QuestionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function getSaveFormAction(): Action
    {
        return parent::getSaveFormAction()
            ->submit(null)
            ->action(fn () => $this->save())
            ->requiresConfirmation(fn (): bool => $this->isTurningOffReflectionInUse())
            ->modal(fn (): bool => $this->isTurningOffReflectionInUse())
            ->modalHeading(__('messages.question_reflection_off_confirm_heading'))
            ->modalDescription(__('messages.question_reflection_in_use_warning'))
            ->modalSubmitActionLabel(__('messages.question_reflection_off_confirm_button'));
    }



    private function isTurningOffReflectionInUse(): bool
    {
        $record = $this->getRecord();

        if (! $record instanceof Question) {
            return false;
        }

        $isScale = ($this->data['response_type'] ?? null)
            === ResponseType::TYPE_SCALE->value;

        $isDisablingReflection = $record->allow_reflection
            && ! ($this->data['allow_reflection'] ?? true);

        return $isScale
            && $isDisablingReflection
            && $record->responses()->exists();
    }

    protected function afterSave(): void
    {
        Notification::make()
            ->title('Test notification')
            ->success()
            ->send();

        logger()->info('Filament notification session', [
            'session_id' => session()->getId(),
            'mailbox' => session()->get('filament.notifications'),
        ]);
    }
}
