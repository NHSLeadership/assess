<?php

use App\Filament\Resources\Frameworks\Resources\Nodes\Resources\Questions\Pages\EditQuestion;
use App\Models\Question;
use App\Models\Rater;
use App\Models\Response;
use App\Models\User;
use Auth0\Laravel\Entities\CredentialEntity;
use Auth0\Laravel\Guards\GuardContract;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $admin = new User(['user_id' => 'admin-1', 'name' => 'Admin']);
    $credential = CredentialEntity::create(user: $admin, accessTokenDecoded: ['permissions' => [
        'question:viewAny', 'question:view', 'question:update',
        'framework:viewAny', 'framework:view', 'node:viewAny', 'node:view',
    ]]);
    auth('auth0-session')->setImpersonating($credential, GuardContract::SOURCE_SESSION);
    $this->actingAs($admin, 'auth0-session');

    $this->setup = createFrameworkWithNodeAndQuestionsForVariants(1);
    $this->question = $this->setup['questions']->first();
    $this->question->update(['scale_id' => $this->setup['scale']->id]);
});

function addResponse(Question $question, array $setup): void
{
    $user = makeAuthUser();

    Response::create([
        'assessment_id' => createAssessmentForUser($user, $setup['framework'])->id,
        'rater_id' => Rater::factory()->create(['subject_id' => $user->user_id])->id,
        'question_id' => $question->id,
        'scale_option_id' => $setup['scaleOption']->id,
    ]);
}

function editQuestionPage(Question $question, array $setup)
{
    return Livewire::test(EditQuestion::class, ['record' => $question->id, 'parentRecord' => $setup['node']]);
}

function saveAction(): TestAction
{
    return TestAction::make('save')->schemaComponent('form-actions', schema: 'content');
}

it('warns about turning off the reflection box only when the question has responses', function () {
    $url = "/admin/frameworks/{$this->setup['framework']->id}/nodes/{$this->setup['node']->id}/questions/{$this->question->id}/edit";
    $warning = trans('messages.question_reflection_in_use_warning');

    $this->get($url)->assertOk()->assertSee('Show optional reflection box')->assertDontSee($warning);

    addResponse($this->question, $this->setup);

    $this->get($url)->assertOk()->assertSee($warning);
});

it('saves without confirmation when the question has no responses', function () {
    editQuestionPage($this->question, $this->setup)
        ->fillForm(['allow_reflection' => false])
        ->mountAction(saveAction())
        ->assertActionNotMounted(saveAction())
        ->assertHasNoFormErrors();

    expect($this->question->fresh()->allow_reflection)->toBeFalse();
});

it('saves without confirmation when the reflection box is switched off and back on', function () {
    addResponse($this->question, $this->setup);

    editQuestionPage($this->question, $this->setup)
        ->fillForm(['allow_reflection' => false])
        ->fillForm(['allow_reflection' => true, 'title' => 'Updated title'])
        ->mountAction(saveAction())
        ->assertActionNotMounted(saveAction())
        ->assertHasNoFormErrors();

    expect($this->question->fresh())
        ->allow_reflection->toBeTrue()
        ->title->toBe('Updated title');
});

it('asks for confirmation before turning off the reflection box on a question with responses', function () {
    addResponse($this->question, $this->setup);

    $page = editQuestionPage($this->question, $this->setup)
        ->fillForm(['allow_reflection' => false])
        ->mountAction(saveAction())
        ->assertActionMounted(saveAction());

    expect($this->question->fresh()->allow_reflection)->toBeTrue();

    $page->callMountedAction()->assertHasNoFormErrors();

    expect($this->question->fresh()->allow_reflection)->toBeFalse();
});
