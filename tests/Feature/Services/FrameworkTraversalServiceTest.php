<?php

use App\Models\Framework;
use App\Models\Node;
use App\Models\Question;
use App\Services\FrameworkTraversalService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function traversalNode(Framework $framework, array $attributes = []): Node
{
    $node = Node::factory()->create(['framework_id' => $framework->id] + $attributes);
    Question::factory()->create(['node_id' => $node->id, 'active' => true]);

    return $node;
}

it('places a node before its children by default', function () {
    $framework = Framework::factory()->create();
    $standard = traversalNode($framework, ['order' => 1]);
    $competencyA = traversalNode($framework, ['parent_id' => $standard->id, 'order' => 1]);
    $competencyB = traversalNode($framework, ['parent_id' => $standard->id, 'order' => 2]);
    $nextStandard = traversalNode($framework, ['order' => 2]);

    $ids = app(FrameworkTraversalService::class)->orderedQuestionNodes($framework->id)->pluck('id')->all();

    expect($ids)->toBe([$standard->id, $competencyA->id, $competencyB->id, $nextStandard->id]);
});

it('places a node after its descendants when show_after_children is set', function () {
    $framework = Framework::factory()->create();
    $standard = traversalNode($framework, ['order' => 1, 'show_after_children' => true]);
    $competencyA = traversalNode($framework, ['parent_id' => $standard->id, 'order' => 1, 'show_after_children' => true]);
    $grandchild = traversalNode($framework, ['parent_id' => $competencyA->id, 'order' => 1]);
    $competencyB = traversalNode($framework, ['parent_id' => $standard->id, 'order' => 2]);
    $nextStandard = traversalNode($framework, ['order' => 2]);

    $service = app(FrameworkTraversalService::class);

    expect($service->orderedQuestionNodes($framework->id)->pluck('id')->all())
        ->toBe([$grandchild->id, $competencyA->id, $competencyB->id, $standard->id, $nextStandard->id])
        ->and($service->orderedHierarchyNodes($framework->id)->pluck('id')->all())
        ->toBe([$standard->id, $competencyA->id, $grandchild->id, $competencyB->id, $nextStandard->id]);
});
