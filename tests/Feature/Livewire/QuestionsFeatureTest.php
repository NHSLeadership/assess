<?php

use App\Enums\ResponseType;
use App\Livewire\Questions;
use App\Models\Assessment;
use App\Models\AssessmentVariantSelection;
use App\Models\AssessmentRater;
use App\Models\Framework;
use App\Models\FrameworkVariantAttribute;
use App\Models\FrameworkVariantOption;
use App\Models\Node;
use App\Models\NodeType;
use App\Models\Question;
use App\Models\Rater;
use App\Models\Scale;
use App\Models\ScaleOption;
use App\Models\ScaleOptionVariant;
use App\Models\ScaleOptionVariantMatch;
use App\Models\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('redirects to summary when assessment is submitted', function () {
    $user = makeAuthUser();
    Livewire::actingAs($user);
    $rater = raterForUser($user);

    $setup = createFrameworkWithNodeAndQuestions();

    // Assessment marked as submitted
    $assessment = Assessment::factory()->create([
        'framework_id' => $setup['framework']->id,
        'user_id' => $user->user_id,
        'submitted_at' => now(),
    ]);

    Livewire::test(Questions::class, [
        'assessmentId' => $assessment->id,
    ])
        ->assertRedirect(route('summary', [
            'frameworkId' => $setup['framework']->id,
            'assessmentId' => $assessment->id,
        ]));
});

it('redirects to summary when assessment is finished', function () {
    $user = makeAuthUser();
    Livewire::actingAs($user);
    $rater = raterForUser($user);

    $setup = createFrameworkWithNodeAndQuestions(1);

    // Assessment marked as finished
    $assessment = Assessment::factory()->create([
        'framework_id' => $setup['framework']->id,
        'user_id' => $user->user_id,
    ]);

    $response = createResponseForAssessment($assessment, $rater, $setup['questions'][0], $setup['scaleOption']);

    Livewire::test(Questions::class, [
        'assessmentId' => $assessment->id,
    ])
        ->assertRedirect(route('summary', [
            'frameworkId' => $setup['framework']->id,
            'assessmentId' => $assessment->id,
        ]));
});

it('jumps to the specified node when nodeId is provided', function () {
    $user = makeAuthUser();
    Livewire::actingAs($user);
    $rater = raterForUser($user);

    // Framework
    $framework = Framework::factory()->create();

    //
    $setup2 = createNodeAndQuestionsForFramework($framework, 2, 1);
    $setup2 = createNodeAndQuestionsForFramework($framework, 2, 2);

    // Assessment
    $assessment = Assessment::factory()->create([
        'framework_id' => $framework->id,
        'user_id' => $user->user_id,
    ]);

    // Mount component with nodeId = nodeB
    Livewire::test(Questions::class, [
        'assessmentId' => $assessment->id,
        'nodeId' => $setup2['node']->id,
        'action' => 'edit',
    ])
        ->assertSet('nodeKeyId', 1);

});

it('moves to the next node when on the last page', function () {
    $user = makeAuthUser();
    Livewire::actingAs($user);

    // Framework
    $framework = Framework::factory()->create();

    // Node A (first node)
    $nodeType = NodeType::factory()->create();
    $nodeA = Node::factory()->create([
        'framework_id' => $framework->id,
        'node_type_id' => $nodeType->id,
        'order' => 1,
    ]);

    // Node B (second node)
    $nodeB = Node::factory()->create([
        'framework_id' => $framework->id,
        'node_type_id' => $nodeType->id,
        'order' => 2,
    ]);

    // Scale + option
    $scale = Scale::factory()->create();
    $scaleOption = ScaleOption::factory()->create(['scale_id' => $scale->id]);

    // Node A has exactly 3 questions (fits on one page)
    $questionsA = Question::factory()->count(3)->create([
        'node_id' => $nodeA->id,
        'response_type' => ResponseType::TYPE_SCALE->value,
        'scale_id' => $scale->id,
    ]);

    // Node B has 1 question (not relevant for this test)
    Question::factory()->create([
        'node_id' => $nodeB->id,
        'response_type' => ResponseType::TYPE_SCALE->value,
        'scale_id' => $scale->id,
    ]);

    // Assessment
    $assessment = Assessment::factory()->create([
        'framework_id' => $framework->id,
        'user_id' => $user->user_id,
    ]);

    // Rater (must match component logic)
    $rater = Rater::factory()->create([
        'subject_id'  => $user->user_id,
    ]);

    AssessmentRater::factory()->create([
        'assessment_id' => $assessment->id,
        'rater_id' => $rater->id,
    ]);

    // Prepare data for all 3 questions on node A
    $data = [];
    foreach ($questionsA as $q) {
        $data["question_{$q->id}"] = $scaleOption->id;
    }

    $test = Livewire::test(Questions::class, [
        'assessmentId' => $assessment->id,
    ]);

    $test->set('data', $data)
        ->call('storeNext');

    $this->assertDatabaseHas('responses', [
        'assessment_id' => $assessment->id,
        'question_id' => $questionsA[0]->id,
        'scale_option_id' => $scaleOption->id,
    ]);
});

it('shows validation errors when required questions are unanswered', function () {
    $user = makeAuthUser();
    Livewire::actingAs($user);

    // Framework
    $framework = Framework::factory()->create();

    // Node
    $nodeType = NodeType::factory()->create();
    $node = Node::factory()->create([
        'framework_id' => $framework->id,
        'node_type_id' => $nodeType->id,
        'order' => 1,
    ]);

    // Scale + option
    $scale = Scale::factory()->create();
    $scaleOption = ScaleOption::factory()->create(['scale_id' => $scale->id]);

    // Create 2 required questions
    $questions = Question::factory()->count(2)->create([
        'node_id' => $node->id,
        'response_type' => ResponseType::TYPE_SCALE->value,
        'scale_id' => $scale->id,
        'required' => 1,
    ]);

    // Assessment
    $assessment = Assessment::factory()->create([
        'framework_id' => $framework->id,
        'user_id' => $user->user_id,
    ]);

    $test = Livewire::test(Questions::class, [
        'assessmentId' => $assessment->id,
    ]);

    // Submit with no answers
    $test->call('storeNext')
        ->assertHasErrors([
            'data.question_'.$questions[0]->id,
            'data.question_'.$questions[1]->id,
        ]);
});

it('uses rater-specific stage-matched scale option text when variant conditions match', function () {
    $user = makeAuthUser();
    Livewire::actingAs($user);

    $framework = Framework::factory()->create();
    $nodeType = NodeType::factory()->create();
    $node = Node::factory()->create([
        'framework_id' => $framework->id,
        'node_type_id' => $nodeType->id,
    ]);

    $scale = Scale::factory()->create();
    $scaleOption = ScaleOption::factory()->create([
        'scale_id' => $scale->id,
        'label' => 'Insufficient',
        'description' => 'Cannot do this without help.',
    ]);

    $question = Question::factory()->create([
        'node_id' => $node->id,
        'response_type' => ResponseType::TYPE_SCALE->value,
        'scale_id' => $scale->id,
        'required' => true,
    ]);

    $assessment = Assessment::factory()->create([
        'framework_id' => $framework->id,
        'user_id' => $user->user_id,
    ]);

    $attribute = FrameworkVariantAttribute::factory()->create([
        'framework_id' => $framework->id,
        'key' => 'stage',
        'label' => 'Career stage',
    ]);

    $selectedOption = FrameworkVariantOption::factory()->create([
        'framework_variant_attribute_id' => $attribute->id,
        'value' => 'first-time-manager',
        'label' => 'First time manager',
    ]);

    AssessmentVariantSelection::query()->create([
        'assessment_id' => $assessment->id,
        'framework_variant_attribute_id' => $attribute->id,
        'framework_variant_option_id' => $selectedOption->id,
    ]);

    $variant = ScaleOptionVariant::factory()->create([
        'scale_option_id' => $scaleOption->id,
        'audience' => 'rater',
        'text' => 'They cannot do this without help.',
        'priority' => 10,
    ]);

    ScaleOptionVariantMatch::factory()->create([
        'scale_option_variant_id' => $variant->id,
        'framework_variant_attribute_id' => $attribute->id,
        'framework_variant_option_id' => $selectedOption->id,
    ]);

    $rater = Rater::factory()->create([
        'subject_id' => $user->user_id,
    ]);

    AssessmentRater::factory()->create([
        'assessment_id' => $assessment->id,
        'rater_id' => $rater->id,
    ]);

    $component = Livewire::test(Questions::class, [
        'assessmentId' => $assessment->id,
        'raterId' => $rater->id,
    ]);

    $scaleOptions = $component->instance()->buildScaleOptions($question->fresh(['scale']));

    expect($scaleOptions[$scaleOption->id])
        ->toBe('Insufficient - They cannot do this without help.');
});

it('falls back to default scale option text when a variant condition is missing', function () {
    $user = makeAuthUser();
    Livewire::actingAs($user);

    $framework = Framework::factory()->create();
    $nodeType = NodeType::factory()->create();
    $node = Node::factory()->create([
        'framework_id' => $framework->id,
        'node_type_id' => $nodeType->id,
    ]);

    $scale = Scale::factory()->create();
    $scaleOption = ScaleOption::factory()->create([
        'scale_id' => $scale->id,
        'label' => 'Insufficient',
        'description' => 'Cannot do this without help.',
    ]);

    $question = Question::factory()->create([
        'node_id' => $node->id,
        'response_type' => ResponseType::TYPE_SCALE->value,
        'scale_id' => $scale->id,
        'required' => true,
    ]);

    $assessment = Assessment::factory()->create([
        'framework_id' => $framework->id,
        'user_id' => $user->user_id,
    ]);

    $stageAttribute = FrameworkVariantAttribute::factory()->create([
        'framework_id' => $framework->id,
        'key' => 'stage',
        'label' => 'Career stage',
    ]);

    $audienceAttribute = FrameworkVariantAttribute::factory()->create([
        'framework_id' => $framework->id,
        'key' => 'audience',
        'label' => 'Audience',
    ]);

    $selectedOption = FrameworkVariantOption::factory()->create([
        'framework_variant_attribute_id' => $stageAttribute->id,
        'value' => 'first-time-manager',
        'label' => 'First time manager',
    ]);

    $missingOption = FrameworkVariantOption::factory()->create([
        'framework_variant_attribute_id' => $audienceAttribute->id,
        'value' => 'public',
        'label' => 'Public',
    ]);

    AssessmentVariantSelection::query()->create([
        'assessment_id' => $assessment->id,
        'framework_variant_attribute_id' => $stageAttribute->id,
        'framework_variant_option_id' => $selectedOption->id,
    ]);

    $variant = ScaleOptionVariant::factory()->create([
        'scale_option_id' => $scaleOption->id,
        'audience' => 'rater',
        'text' => 'They cannot do this without help.',
        'priority' => 10,
    ]);

    ScaleOptionVariantMatch::factory()->create([
        'scale_option_variant_id' => $variant->id,
        'framework_variant_attribute_id' => $stageAttribute->id,
        'framework_variant_option_id' => $selectedOption->id,
    ]);

    ScaleOptionVariantMatch::factory()->create([
        'scale_option_variant_id' => $variant->id,
        'framework_variant_attribute_id' => $audienceAttribute->id,
        'framework_variant_option_id' => $missingOption->id,
    ]);

    $rater = Rater::factory()->create([
        'subject_id' => $user->user_id,
    ]);

    AssessmentRater::factory()->create([
        'assessment_id' => $assessment->id,
        'rater_id' => $rater->id,
    ]);

    $component = Livewire::test(Questions::class, [
        'assessmentId' => $assessment->id,
        'raterId' => $rater->id,
    ]);

    $scaleOptions = $component->instance()->buildScaleOptions($question->fresh(['scale']));

    expect($scaleOptions[$scaleOption->id])
        ->toBe('Insufficient - Cannot do this without help.');
});

it('uses matching variant text even when assessment has unrelated extra selections', function () {
    $user = makeAuthUser();
    Livewire::actingAs($user);

    $framework = Framework::factory()->create();
    $nodeType = NodeType::factory()->create();
    $node = Node::factory()->create([
        'framework_id' => $framework->id,
        'node_type_id' => $nodeType->id,
    ]);

    $scale = Scale::factory()->create();
    $scaleOption = ScaleOption::factory()->create([
        'scale_id' => $scale->id,
        'label' => 'Insufficient',
        'description' => 'Cannot do this without help.',
    ]);

    $question = Question::factory()->create([
        'node_id' => $node->id,
        'response_type' => ResponseType::TYPE_SCALE->value,
        'scale_id' => $scale->id,
        'required' => true,
    ]);

    $assessment = Assessment::factory()->create([
        'framework_id' => $framework->id,
        'user_id' => $user->user_id,
    ]);

    $stageAttribute = FrameworkVariantAttribute::factory()->create([
        'framework_id' => $framework->id,
        'key' => 'stage',
        'label' => 'Career stage',
    ]);

    $regionAttribute = FrameworkVariantAttribute::factory()->create([
        'framework_id' => $framework->id,
        'key' => 'region',
        'label' => 'Region',
    ]);

    $matchingOption = FrameworkVariantOption::factory()->create([
        'framework_variant_attribute_id' => $stageAttribute->id,
        'value' => 'first-time-manager',
        'label' => 'First time manager',
    ]);

    $unrelatedOption = FrameworkVariantOption::factory()->create([
        'framework_variant_attribute_id' => $regionAttribute->id,
        'value' => 'north',
        'label' => 'North',
    ]);

    AssessmentVariantSelection::query()->create([
        'assessment_id' => $assessment->id,
        'framework_variant_attribute_id' => $stageAttribute->id,
        'framework_variant_option_id' => $matchingOption->id,
    ]);

    AssessmentVariantSelection::query()->create([
        'assessment_id' => $assessment->id,
        'framework_variant_attribute_id' => $regionAttribute->id,
        'framework_variant_option_id' => $unrelatedOption->id,
    ]);

    $variant = ScaleOptionVariant::factory()->create([
        'scale_option_id' => $scaleOption->id,
        'audience' => 'rater',
        'text' => 'They cannot do this without help.',
        'priority' => 10,
    ]);

    ScaleOptionVariantMatch::factory()->create([
        'scale_option_variant_id' => $variant->id,
        'framework_variant_attribute_id' => $stageAttribute->id,
        'framework_variant_option_id' => $matchingOption->id,
    ]);

    $rater = Rater::factory()->create([
        'subject_id' => $user->user_id,
    ]);

    AssessmentRater::factory()->create([
        'assessment_id' => $assessment->id,
        'rater_id' => $rater->id,
    ]);

    $component = Livewire::test(Questions::class, [
        'assessmentId' => $assessment->id,
        'raterId' => $rater->id,
    ]);

    $scaleOptions = $component->instance()->buildScaleOptions($question->fresh(['scale']));

    expect($scaleOptions[$scaleOption->id])
        ->toBe('Insufficient - They cannot do this without help.');
});

it('clears validation errors when navigating to the previous question', function () {
    $user = makeAuthUser();
    Livewire::actingAs($user);

    $framework = Framework::factory()->create();

    $nodeType = NodeType::factory()->create();

    // Need at least 2 nodes so goPrevious() does not redirect away
    $node1 = Node::factory()->create([
        'framework_id' => $framework->id,
        'node_type_id' => $nodeType->id,
        'order' => 1,
    ]);

    $node2 = Node::factory()->create([
        'framework_id' => $framework->id,
        'node_type_id' => $nodeType->id,
        'order' => 2,
    ]);

    $scale = Scale::factory()->create();

    Question::factory()->create([
        'node_id' => $node1->id,
        'response_type' => ResponseType::TYPE_SCALE->value,
        'scale_id' => $scale->id,
        'required' => true,
    ]);

    Question::factory()->create([
        'node_id' => $node2->id,
        'response_type' => ResponseType::TYPE_SCALE->value,
        'scale_id' => $scale->id,
        'required' => true,
    ]);

    $assessment = Assessment::factory()->create([
        'framework_id' => $framework->id,
        'user_id' => $user->user_id,
    ]);

    Livewire::test(Questions::class, [
        'assessmentId' => $assessment->id,
    ])
        ->set('nodeKeyId', 1) // simulate being on second node
        ->call('storeNext')
        ->assertHasErrors()
        ->call('goPrevious')
        ->assertHasNoErrors();
});

it('redirects to signed rater summary route when rater finishes assessment', function () {
    $user = makeAuthUser();
    Livewire::actingAs($user);

    $rater = Rater::factory()->create([
        'subject_id' => $user->user_id,
    ]);

    $setup = createFrameworkWithNodeAndQuestions(1);

    $framework = $setup['framework'];
    $question = $setup['questions'][0];
    $scaleOption = $setup['scaleOption'];

    $assessment = Assessment::factory()->create([
        'framework_id' => $framework->id,
        'user_id' => $user->user_id,
    ]);

    AssessmentRater::factory()->create([
        'assessment_id' => $assessment->id,
        'rater_id' => $rater->id,
    ]);

    $expectedUrl = URL::signedRoute('assessment-rater-summary', [
        'frameworkId' => $framework->id,
        'assessmentId' => $assessment->id,
        'raterId' => $rater->id,
    ]);

    Livewire::test(Questions::class, [
        'assessmentId' => $assessment->id,
        'raterId' => $rater->id,
    ])
        ->set('data', [
            $question->name => $scaleOption->id,
        ])
        ->call('finishAssessment')
        ->assertRedirect($expectedUrl);

    $this->assertDatabaseHas('responses', [
        'assessment_id' => $assessment->id,
        'question_id' => $question->id,
        'rater_id' => $rater->id,
        'scale_option_id' => $scaleOption->id,
    ]);
});

it('resumes to first unanswered node for the current rater only', function () {
    $user = makeAuthUser();
    Livewire::actingAs($user);

    $raterA = Rater::factory()->create([
        'subject_id' => $user->user_id,
    ]);

    $raterB = Rater::factory()->create([
        'subject_id' => $user->user_id,
    ]);

    $framework = Framework::factory()->create();

    $nodeType = NodeType::factory()->create();

    $nodeA = Node::factory()->create([
        'framework_id' => $framework->id,
        'node_type_id' => $nodeType->id,
        'order' => 1,
    ]);

    $nodeB = Node::factory()->create([
        'framework_id' => $framework->id,
        'node_type_id' => $nodeType->id,
        'order' => 2,
    ]);

    $scale = Scale::factory()->create();

    $scaleOption = ScaleOption::factory()->create([
        'scale_id' => $scale->id,
    ]);

    $questionA = Question::factory()->create([
        'node_id' => $nodeA->id,
        'response_type' => ResponseType::TYPE_SCALE->value,
        'scale_id' => $scale->id,
        'active' => true,
        'required' => true,
    ]);

    $questionB = Question::factory()->create([
        'node_id' => $nodeB->id,
        'response_type' => ResponseType::TYPE_SCALE->value,
        'scale_id' => $scale->id,
        'active' => true,
        'required' => true,
    ]);

    $assessment = Assessment::factory()->create([
        'framework_id' => $framework->id,
        'user_id' => $user->user_id,
    ]);

    AssessmentRater::factory()->create([
        'assessment_id' => $assessment->id,
        'rater_id' => $raterA->id,
    ]);

    AssessmentRater::factory()->create([
        'assessment_id' => $assessment->id,
        'rater_id' => $raterB->id,
    ]);

    // Rater A has answered node A.
    Response::factory()->create([
        'assessment_id' => $assessment->id,
        'rater_id' => $raterA->id,
        'question_id' => $questionA->id,
        'scale_option_id' => $scaleOption->id,
    ]);

    // Rater B has answered node B.
    // This must NOT count for rater A.
    Response::factory()->create([
        'assessment_id' => $assessment->id,
        'rater_id' => $raterB->id,
        'question_id' => $questionB->id,
        'scale_option_id' => $scaleOption->id,
    ]);

    Livewire::test(Questions::class, [
        'assessmentId' => $assessment->id,
        'raterId' => $raterA->id,
    ])
        ->assertSet('nodeKeyId', 1);
});

it('returns textarea validation messages', function () {
    $user = makeAuthUser();
    Livewire::actingAs($user);

    $question = Question::factory()->make([
        'name' => 'comments',
        'response_type' => ResponseType::TYPE_TEXTAREA->value,
    ]);

    $component = Mockery::mock(Questions::class, [])->makePartial();
    $component->shouldAllowMockingProtectedMethods();

    $component->shouldReceive('nodeQuestions')
        ->once()
        ->andReturn(collect([$question]));

    $messages = invade($component)->messages();

    $key = 'data.'.$question['name'];

    expect($messages[$key . '.required'])
        ->toBe('Enter your response')
        ->and($messages[$key . '.max'])
        ->toContain('Your response must be less than');
});

it('returns 404 when rater assessment does not exist', function () {
    $user = makeAuthUser();

    $framework = Framework::factory()->create();

    $assessment = Assessment::factory()->create([
        'framework_id' => $framework->id,
        'user_id' => $user->user_id,
    ]);

    $this->actingAs($user);

    $url = URL::signedRoute('assessment-rater', [
        'frameworkId' => $framework->id,
        'assessmentId' => $assessment->id,
        'raterId' => 999999,
    ]);

    $this->get($url)
        ->assertNotFound();
});

function makeStandardsFramework(): array
{
    $framework = Framework::factory()->create();
    $nodeType = NodeType::factory()->create();
    $scale = Scale::factory()->create();
    $scaleOption = ScaleOption::factory()->create(['scale_id' => $scale->id]);

    $standards = collect([1, 2])->map(fn ($order) => Node::factory()->create([
        'framework_id' => $framework->id,
        'node_type_id' => $nodeType->id,
        'order' => $order,
    ]));

    $scaleQuestions = $standards->flatMap(fn (Node $standard) => collect([1, 2, 3])->map(function ($order) use ($framework, $nodeType, $standard, $scale) {
        $competency = Node::factory()->create([
            'framework_id' => $framework->id,
            'node_type_id' => $nodeType->id,
            'parent_id' => $standard->id,
            'order' => $order,
        ]);

        return Question::factory()->create([
            'node_id' => $competency->id,
            'response_type' => ResponseType::TYPE_SCALE->value,
            'scale_id' => $scale->id,
            'required' => true,
            'active' => true,
        ]);
    }));

    // Optional, external-assessor-only comment box on the first standard
    $comment = Question::factory()->create([
        'node_id' => $standards[0]->id,
        'response_type' => ResponseType::TYPE_TEXTAREA->value,
        'scale_id' => null,
        'required' => false,
        'active' => true,
    ]);
    $comment->variants()->create(['text' => 'Comments on this standard', 'audience' => 'rater']);

    return compact('framework', 'standards', 'scaleQuestions', 'scaleOption', 'comment');
}

it('groups an external assessor\'s questions into one page per standard', function () {
    $user = makeAuthUser();
    Livewire::actingAs($user);

    $setup = makeStandardsFramework();
    $rater = Rater::factory()->create(['subject_id' => $user->user_id]);
    $assessment = Assessment::factory()->create([
        'framework_id' => $setup['framework']->id,
        'user_id' => $user->user_id,
    ]);
    AssessmentRater::factory()->create(['assessment_id' => $assessment->id, 'rater_id' => $rater->id]);

    $firstPage = $setup['scaleQuestions']->take(3)->push($setup['comment']);

    $component = Livewire::test(Questions::class, [
        'assessmentId' => $assessment->id,
        'raterId' => $rater->id,
    ])->assertSet('nodeKeyId', 0);

    expect($component->instance()->nodes->count())->toBe(2)
        ->and($component->viewData('questions')->pluck('id')->all())->toBe($firstPage->pluck('id')->all());

    // The comment box is optional and there is no per-question reflection box
    $component
        ->assertDontSee(__('pages.questions.reflection-label'), false)
        ->set('data', $setup['scaleQuestions']->take(3)->mapWithKeys(fn ($q) => [$q->name => $setup['scaleOption']->id])->all())
        ->call('storeNext')
        ->assertHasNoErrors()
        ->assertSet('nodeKeyId', 1);

    expect(Response::where('rater_id', $rater->id)->count())->toBe(3);
});

it('keeps one page per competency for the self assessor and hides rater comment boxes', function () {
    $user = makeAuthUser();
    Livewire::actingAs($user);

    $setup = makeStandardsFramework();
    Rater::factory()->create(['subject_id' => $user->user_id]);
    $assessment = Assessment::factory()->create([
        'framework_id' => $setup['framework']->id,
        'user_id' => $user->user_id,
    ]);

    $component = Livewire::test(Questions::class, ['assessmentId' => $assessment->id]);

    expect($component->instance()->nodes->count())->toBe(6)
        ->and($component->viewData('questions')->pluck('id')->all())->toBe([$setup['scaleQuestions'][0]->id]);
});
