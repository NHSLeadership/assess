<?php

use App\Enums\RaterType;
use App\Enums\ResponseType;
use App\Models\Assessment;
use App\Models\Framework;
use App\Models\Node;
use App\Models\NodeType;
use App\Models\Question;
use App\Models\Rater;
use App\Models\Response;
use App\Models\Scale;
use App\Models\ScaleOption;
use App\Services\AssessmentReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('excludes external assessor answers from self scores', function () {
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

    $scale = Scale::factory()->create();
    $two = ScaleOption::factory()->create(['scale_id' => $scale->id, 'value' => 2]);
    $four = ScaleOption::factory()->create(['scale_id' => $scale->id, 'value' => 4]);

    $question = Question::factory()->create([
        'node_id' => $competency->id,
        'scale_id' => $scale->id,
        'response_type' => ResponseType::TYPE_SCALE->value,
    ]);

    $assessment = Assessment::factory()->create([
        'user_id' => 1,
        'framework_id' => $framework->id,
        'submitted_at' => now(),
    ]);

    $selfRater = Rater::factory()->create(['subject_id' => 1]);
    $manager = Rater::factory()->create(['subject_id' => 1]);
    $manager->assessments()->attach($assessment->id, [
        'type' => RaterType::Manager->value,
        'submitted_at' => now(),
    ]);

    foreach ([[$selfRater, $two, 'Self reflection'], [$manager, $four, 'Manager comment']] as [$rater, $option, $comment]) {
        Response::factory()->create([
            'assessment_id' => $assessment->id,
            'rater_id' => $rater->id,
            'question_id' => $question->id,
            'scale_option_id' => $option->id,
            'textarea' => $comment,
        ]);
    }

    $service = new AssessmentReportService($framework->id, $assessment->id);

    expect($service->responses()->pluck('rater_id')->all())->toBe([$selfRater->id])
        ->and($service->averageForNode($standard))->toBe(2.0);

    $datasets = collect($service->barChart($standard, true)['data']['datasets'])
        ->pluck('data', 'label');

    expect($datasets['Self'])->toBe([2.0])
        ->and($datasets['Manager'])->toBe([4.0]);

    expect($service->averageRaterScoreForStandard($standard))->toBe(4.0);

    $feedback = $service->raterFeedbackByStandard();

    expect($feedback->keys()->all())->toBe([$standard->id])
        ->and($feedback[$standard->id]['scores_by_type']->keys()->all())->toBe([RaterType::Manager->value]);

    expect($service->raterCommentsByNode())->toBeEmpty();

    config(['app.show_rater_comments' => true]);

    expect($service->raterCommentsByNode()->map->all()->all())
        ->toBe([$competency->id => ['Manager comment']]);
});
