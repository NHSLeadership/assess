<?php

use App\Enums\RaterType;
use App\Exceptions\AssessmentFrameworkMismatchException;
use App\Exceptions\AssessmentNotFoundException;
use App\Exceptions\AssessmentNotSubmittedException;
use App\Exceptions\FrameworkNotFoundException;
use App\Livewire\AssessmentReport;
use App\Models\Assessment;
use App\Models\Framework;
use App\Models\Node;
use App\Models\NodeType;
use App\Models\Question;
use App\Models\Rater;
use App\Models\Response;
use App\Models\Scale;
use App\Models\ScaleOption;
use App\Models\User;
use App\Services\AssessmentReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('throws FrameworkNotFoundException when framework does not exist', function () {
    $framework = Framework::factory()->create();

    $assessment = Assessment::factory()->create([
        'user_id' => 1,
        'framework_id' => $framework->id,
        'submitted_at' => now(),
    ]);

    $component = new AssessmentReport;

    $this->expectException(FrameworkNotFoundException::class);

    $component->mount(
        frameworkId: 999,              // nonexistent
        assessmentId: $assessment->id,
    );
});

it('throws AssessmentNotFoundException when assessment does not exist', function () {
    $framework = Framework::factory()->create();

    $nonExistentAssessmentId = 999;

    $component = new AssessmentReport;

    $this->expectException(AssessmentNotFoundException::class);

    $component->mount(
        frameworkId: $framework->id,
        assessmentId: $nonExistentAssessmentId
    );
});

it('throws AssessmentFrameworkMismatchException when assessment belongs to a different framework', function () {
    $frameworkA = Framework::factory()->create();
    $frameworkB = Framework::factory()->create();

    $user = User::factory()->make([
        'user_id' => 1,
    ]);
    $this->actingAs($user);

    $assessment = Assessment::factory()->create([
        'user_id' => 1,
        'framework_id' => $frameworkB->id, // belongs to B
        'submitted_at' => now(),
    ]);

    $component = new AssessmentReport;

    $this->expectException(AssessmentFrameworkMismatchException::class);

    $component->mount(
        frameworkId: $frameworkA->id,   // passing A
        assessmentId: $assessment->id   // but assessment belongs to B
    );
});

it('throws AssessmentNotSubmittedException when assessment is not submitted', function () {
    $framework = Framework::factory()->create();

    $user = User::factory()->make([
        'user_id' => 1,
    ]);
    $this->actingAs($user);

    $assessment = Assessment::factory()->create([
        'user_id' => 1,
        'framework_id' => $framework->id,
        'submitted_at' => null, // key condition
    ]);

    $component = new AssessmentReport;

    $this->expectException(AssessmentNotSubmittedException::class);

    $component->mount(
        frameworkId: $framework->id,
        assessmentId: $assessment->id
    );
});

it('populates report data when framework and assessment are valid and submitted', function () {
    $framework = Framework::factory()->create();

    $user = User::factory()->make([
        'user_id' => 1,
    ]);
    $this->actingAs($user);

    $assessment = Assessment::factory()->create([
        'user_id' => 1,
        'framework_id' => $framework->id,
        'submitted_at' => now(),
    ]);

    // Create a valid node type to satisfy FK
    $nodeType = NodeType::factory()->create();

    // Create a node that belongs to the framework and has a valid node_type_id
    $node = Node::factory()->create([
        'framework_id' => $framework->id,
        'node_type_id' => $nodeType->id,
    ]);

    // Mock the service that mount() resolves from the container
    $service = Mockery::mock(AssessmentReportService::class);
    $this->app->bind(AssessmentReportService::class, fn () => $service);
    $service->shouldReceive('barChart')
        ->with($node, false)
        ->andReturn([
            'node_id' => $node->id,
            'id' => 'barChart_'.$node->id,
        ]);
    $service->shouldReceive('radarChart')->andReturn([
        'data' => ['radar-data'],
        'options' => ['radar-options'],
    ]);
    $service->shouldReceive('variantAttributeLabel')->andReturn('Variant Label');
    $service->shouldReceive('nodes')->andReturn(collect([$node]));
    $service->shouldReceive('signpostsForNode')->with($node)->andReturn(['signpost']);
    $service->shouldReceive('raterFeedbackByStandard')->andReturn(collect());
    $service->shouldReceive('raterCommentsByNode')->andReturn(collect());

    $component = new AssessmentReport;
    $component->mount($framework->id, $assessment->id);

    expect($component->barCharts)->toBe([
        $node->id => [
            'node_id' => $node->id,
            'id' => 'barChart_'.$node->id,
        ],
    ])
    ->and($component->radarData)->toBe(['radar-data'])
    ->and($component->radarOptions)->toBe(['radar-options'])
    ->and($component->variantAttributeLabel)->toBe('Variant Label')
    ->and($component->signposts)->toBe([
        $node->id => ['signpost'],
    ]);
});

it('returns nodes for the framework in the correct order', function () {
    $frameworkA = Framework::factory()->create();
    $frameworkB = Framework::factory()->create();

    $nodeType = NodeType::factory()->create();

    // Nodes for framework A (should be returned)
    $node1 = Node::factory()->create([
        'framework_id' => $frameworkA->id,
        'node_type_id' => $nodeType->id,
        'order' => 2,
    ]);

    $node2 = Node::factory()->create([
        'framework_id' => $frameworkA->id,
        'node_type_id' => $nodeType->id,
        'order' => 1,
    ]);

    // Node for framework B (should NOT be returned)
    Node::factory()->create([
        'framework_id' => $frameworkB->id,
        'node_type_id' => $nodeType->id,
        'order' => 1,
    ]);

    $scale = Scale::factory()->create();

    Question::factory()->create([
        'node_id' => $node1->id,
        'scale_id' => $scale->id,
    ]);

    Question::factory()->create([
        'node_id' => $node2->id,
        'scale_id' => $scale->id,
    ]);

    $component = new AssessmentReport;
    $component->frameworkId = $frameworkA->id;

    $nodes = $component->nodes();

    expect($nodes->pluck('id')->all())->toEqual([
        $node2->id,
        $node1->id,
    ]);
});

it('returns responses for the assessment', function () {
    $framework = Framework::factory()->create();

    $assessment = Assessment::factory()->create([
        'user_id' => 1,
        'framework_id' => $framework->id,
        'submitted_at' => now(),
    ]);

    $nodeType = NodeType::factory()->create();

    $node = Node::factory()->create([
        'framework_id' => $framework->id,
        'node_type_id' => $nodeType->id,
    ]);

    $questionA = Question::factory()->create([
        'node_id' => $node->id,
    ]);

    $questionB = Question::factory()->create([
        'node_id' => $node->id,
    ]);

    $scale = Scale::factory()->create();
    $scaleOption = ScaleOption::factory()->create([
        'scale_id' => $scale->id,
    ]);

    $rater = Rater::factory()->create([
        'subject_id'  => 1,
    ]);

    $responseA = Response::factory()->create([
        'assessment_id' => $assessment->id,
        'rater_id' => $rater->id,
        'question_id' => $questionA->id,
        'scale_option_id' => $scaleOption->id,
    ]);

    $responseB = Response::factory()->create([
        'assessment_id' => $assessment->id,
        'rater_id' => $rater->id,
        'question_id' => $questionB->id,
        'scale_option_id' => $scaleOption->id,
    ]);

    // Valid “other assessment” to avoid FK errors
    $otherAssessment = Assessment::factory()->create([
        'user_id' => 1,
        'framework_id' => $framework->id,
        'submitted_at' => now(),
    ]);

    Response::factory()->create([
        'assessment_id' => $otherAssessment->id,
        'rater_id' => $rater->id,
        'question_id' => $questionA->id,
        'scale_option_id' => $scaleOption->id,
    ]);

    $this->actingAs(makeAuthUser(['user_id' => 1]));

    $component = new AssessmentReport;
    $component->assessmentId = $assessment->id;

    $responses = $component->responses();

    expect($responses)->toHaveCount(2)
        ->and($responses->pluck('id')->sort()->values()->all())->toBe(
            collect([$responseA->id, $responseB->id])->sort()->values()->all()
        );

});

it('excludes external assessor responses from the self report', function () {
    $framework = Framework::factory()->create();

    $assessment = Assessment::factory()->create([
        'user_id' => 1,
        'framework_id' => $framework->id,
        'submitted_at' => now(),
    ]);

    $node = Node::factory()->create([
        'framework_id' => $framework->id,
        'node_type_id' => NodeType::factory()->create()->id,
    ]);
    $question = Question::factory()->create(['node_id' => $node->id]);
    $scale = Scale::factory()->create();
    $scaleOption = ScaleOption::factory()->create(['scale_id' => $scale->id]);

    $selfRater = Rater::factory()->create(['subject_id' => 1]);
    $manager = Rater::factory()->create(['subject_id' => 1]);
    $manager->assessments()->attach($assessment->id, [
        'type' => RaterType::Manager->value,
    ]);

    $selfResponse = Response::factory()->create([
        'assessment_id' => $assessment->id,
        'rater_id' => $selfRater->id,
        'question_id' => $question->id,
        'scale_option_id' => $scaleOption->id,
    ]);
    Response::factory()->create([
        'assessment_id' => $assessment->id,
        'rater_id' => $manager->id,
        'question_id' => $question->id,
        'scale_option_id' => $scaleOption->id,
    ]);

    $this->actingAs(makeAuthUser(['user_id' => 1]));

    $component = new AssessmentReport;
    $component->assessmentId = $assessment->id;

    expect($component->responses()->pluck('id')->all())->toBe([$selfResponse->id]);
});

it('returns the rater for the assessment', function () {
    $framework = Framework::factory()->create();

    $user = makeAuthUser();

    // Log in the user so auth()->user() is not null
    $this->actingAs($user);

    // Assessment owned by the "user" as interpreted by the component
    $assessment = Assessment::factory()->create([
        'user_id' => $user->user_id, // must match preferred_username
        'framework_id' => $framework->id,
        'submitted_at' => now(),
    ]);

    // Rater linked to the same "user"
    $rater = Rater::factory()->create([
        'subject_id'  => $user->user_id,
    ]);

    // Pivot: rater ↔ assessment
    $rater->assessments()->attach($assessment->id, [
        'type' => RaterType::Peer->value,
    ]);

    $component = new AssessmentReport;
    $component->assessmentId = $assessment->id;

    $result = $component->rater();

    expect($result?->id)->toBe($rater->id);
});

it('shows 360 comments for competencies the user did not answer', function () {
    config(['app.show_rater_comments' => true]);
    $owner = makeAuthUser(['user_id' => 1]);

    $framework = Framework::factory()->create();
    $nodeType = NodeType::factory()->create();
    $standard = Node::factory()->create([
        'framework_id' => $framework->id,
        'node_type_id' => $nodeType->id,
        'parent_id' => null,
        'order' => 1,
    ]);
    $competency = Node::factory()->create([
        'framework_id' => $framework->id,
        'node_type_id' => $nodeType->id,
        'parent_id' => $standard->id,
        'order' => 1,
    ]);
    $question = Question::factory()->create([
        'node_id' => $competency->id,
        'scale_id' => Scale::factory()->create()->id,
        'response_type' => \App\Enums\ResponseType::TYPE_TEXTAREA->value,
    ]);
    $assessment = Assessment::factory()->create([
        'user_id' => 1,
        'framework_id' => $framework->id,
        'submitted_at' => now(),
    ]);

    Rater::factory()->create(['subject_id' => 1]);
    $manager = Rater::factory()->create(['subject_id' => 1]);
    $manager->assessments()->attach($assessment->id, [
        'type' => RaterType::Manager->value,
        'submitted_at' => now(),
    ]);
    Response::factory()->create([
        'assessment_id' => $assessment->id,
        'rater_id' => $manager->id,
        'question_id' => $question->id,
        'scale_option_id' => null,
        'textarea' => 'Manager only comment',
    ]);

    \Livewire\Livewire::actingAs($owner)
        ->test(AssessmentReport::class, ['frameworkId' => $framework->id, 'assessmentId' => $assessment->id])
        ->assertSee('360 feedback:')
        ->assertSee('Manager only comment');
});

it('shows standard 360 feedback when the last competency has no questions', function () {
    config(['app.show_rater_comments' => true]);
    $owner = makeAuthUser(['user_id' => 1]);

    $framework = Framework::factory()->create();
    $nodeType = NodeType::factory()->create();
    $node = fn (array $attributes) => Node::factory()->create([
        'framework_id' => $framework->id,
        'node_type_id' => $nodeType->id,
        ...$attributes,
    ]);
    $standard = $node(['parent_id' => null, 'order' => 1, 'name' => 'Standard A']);
    $answered = $node(['parent_id' => $standard->id, 'order' => 2]);
    $node(['parent_id' => $standard->id, 'order' => 3]);

    $scale = Scale::factory()->create();
    Question::factory()->create(['node_id' => $answered->id, 'scale_id' => $scale->id]);
    $notes = Question::factory()->create([
        'node_id' => $standard->id,
        'scale_id' => $scale->id,
        'response_type' => \App\Enums\ResponseType::TYPE_TEXTAREA->value,
    ]);
    $assessment = Assessment::factory()->create([
        'user_id' => 1,
        'framework_id' => $framework->id,
        'submitted_at' => now(),
    ]);

    Rater::factory()->create(['subject_id' => 1]);
    $manager = Rater::factory()->create(['subject_id' => 1]);
    $manager->assessments()->attach($assessment->id, [
        'type' => RaterType::Manager->value,
        'submitted_at' => now(),
    ]);
    Response::factory()->create([
        'assessment_id' => $assessment->id,
        'rater_id' => $manager->id,
        'question_id' => $notes->id,
        'scale_option_id' => null,
        'textarea' => 'Standard level comment',
    ]);

    \Livewire\Livewire::actingAs($owner)
        ->test(AssessmentReport::class, ['frameworkId' => $framework->id, 'assessmentId' => $assessment->id])
        ->assertSee('360 feedback on Standard A')
        ->assertSee('Standard level comment');
});
