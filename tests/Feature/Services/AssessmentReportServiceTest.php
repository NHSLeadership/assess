<?php

use App\Enums\RaterType;
use App\Enums\ResponseType;
use App\Models\Assessment;
use App\Models\Framework;
use App\Models\Node;
use App\Models\NodeType;
use App\Models\Question;
use App\Models\Rater;
use App\Models\RaterGroup;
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

    // Removed from this assessment before submitting; their draft answer is kept
    $removedRater = Rater::factory()->create(['subject_id' => 1]);

    foreach ([[$selfRater, $two, 'Self reflection'], [$manager, $four, 'Manager comment'], [$removedRater, $four, 'Removed draft']] as [$rater, $option, $comment]) {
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

it('draws one radar line per external assessor type', function () {
    $framework = Framework::factory()->create();
    $nodeType = NodeType::factory()->create();
    $node = fn (?Node $parent) => Node::factory()->create([
        'framework_id' => $framework->id,
        'node_type_id' => $nodeType->id,
        'parent_id' => $parent?->id,
        'order' => 1,
    ]);
    $standard = $node($node(null));
    $competency = $node($standard);

    $scale = Scale::factory()->create();
    $options = collect([2, 3, 4, 5])->mapWithKeys(fn ($value) => [
        $value => ScaleOption::factory()->create(['scale_id' => $scale->id, 'value' => $value]),
    ]);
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

    $answers = [[null, 2], [RaterType::Peer, 3], [RaterType::Manager, 4], [RaterType::Peer, 5]];
    foreach ($answers as [$type, $value]) {
        $rater = Rater::factory()->create(['subject_id' => 1]);
        if ($type) {
            $rater->assessments()->attach($assessment->id, ['type' => $type->value, 'submitted_at' => now()]);
        }
        Response::factory()->create([
            'assessment_id' => $assessment->id,
            'rater_id' => $rater->id,
            'question_id' => $question->id,
            'scale_option_id' => $options[$value]->id,
        ]);
    }

    $datasets = collect((new AssessmentReportService($framework->id, $assessment->id))
        ->radarChart(false, true)['data']['datasets'])
        ->pluck('data', 'label')
        ->all();

    expect($datasets)->toBe([
        'Self' => [2.0],
        'Manager' => [4.0],
        'Peer' => [4.0],
    ]);
});

it('rolls group feedback up to the standard and hides groups with fewer than three raters', function () {
    $framework = Framework::factory()->create();
    $nodeType = NodeType::factory()->create();
    $node = fn (?Node $parent, int $order = 1) => Node::factory()->create([
        'framework_id' => $framework->id,
        'node_type_id' => $nodeType->id,
        'parent_id' => $parent?->id,
        'order' => $order,
    ]);
    $standard = $node(null);
    $competencies = [$node($standard, 1), $node($standard, 2)];

    $scale = Scale::factory()->create();
    $options = collect([2, 3, 4, 5])->mapWithKeys(fn ($value) => [
        $value => ScaleOption::factory()->create(['scale_id' => $scale->id, 'value' => $value]),
    ]);
    $questions = collect($competencies)->map(fn (Node $competency) => Question::factory()->create([
        'node_id' => $competency->id,
        'scale_id' => $scale->id,
        'response_type' => ResponseType::TYPE_SCALE->value,
    ]));
    $assessment = Assessment::factory()->create([
        'user_id' => 1,
        'framework_id' => $framework->id,
        'submitted_at' => now(),
    ]);

    $answer = fn (Rater $rater, array $values) => $questions->each(fn (Question $question, int $i) => Response::factory()->create([
        'assessment_id' => $assessment->id,
        'rater_id' => $rater->id,
        'question_id' => $question->id,
        'scale_option_id' => $options[$values[$i]]->id,
    ]));

    $answer(Rater::factory()->create(['subject_id' => 1]), [2, 2]);

    // [type, group, scores for competency 1 and 2]
    $teamA = RaterGroup::factory()->create(['subject_id' => 1, 'name' => 'Team A']);
    $teamB = RaterGroup::factory()->create(['subject_id' => 1, 'name' => 'Team B']);
    $raters = [
        [RaterType::Peer, $teamA, [2, 4]],
        [RaterType::Peer, $teamA, [3, 3]],
        [RaterType::Peer, $teamA, [4, 5]],
        [RaterType::Manager, $teamB, [4, 4]],
        [RaterType::Manager, $teamB, [5, 5]],
    ];
    foreach ($raters as [$type, $group, $values]) {
        $rater = Rater::factory()->create(['subject_id' => 1]);
        $rater->assessments()->attach($assessment->id, [
            'type' => $type->value,
            'rater_group_id' => $group->id,
            'submitted_at' => now(),
        ]);
        $answer($rater, $values);
    }

    $feedback = (new AssessmentReportService($framework->id, $assessment->id))->raterFeedbackByStandard();

    expect($feedback->keys()->all())->toBe([$standard->id])
        ->and($feedback[$standard->id]['scores_by_type']->all())->toBe([
            RaterType::Peer->value => ['rater_count' => 3, 'average' => 3.5],
            RaterType::Manager->value => ['rater_count' => 2, 'average' => 4.5],
        ])
        ->and($feedback[$standard->id]['groups']->all())->toBe([
            'Team A' => ['rater_count' => 3, 'average' => 3.5],
        ]);
});
