<?php

use App\Http\Controllers\AssessmentReportPdfController;

it('returns the PDF with a Content-Length matching the byte size so truncated downloads can be detected', function () {
    $pdf = "%PDF-1.7\n\xE2\x9C\x93 binary \x00\xFF body\n%%EOF";

    $method = new ReflectionMethod(AssessmentReportPdfController::class, 'pdfResponse');
    $response = $method->invoke(new AssessmentReportPdfController(), $pdf);

    expect($response->getStatusCode())->toBe(200)
        ->and($response->getContent())->toBe($pdf)
        ->and($response->headers->get('Content-Length'))->toBe((string) strlen($pdf))
        ->and($response->headers->get('Content-Type'))->toBe('application/pdf')
        ->and($response->headers->get('Content-Disposition'))->toBe('attachment; filename="assessment-report.pdf"')
        ->and($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->headers->get('Cache-Control'))->toContain('no-transform');
});

it('only lets the assessment owner download the PDF report', function () {
    $owner = makeAuthUser(['user_id' => 1000000000]);
    $otherUser = makeAuthUser(['user_id' => 2000000000]);
    $framework = \App\Models\Framework::factory()->create();
    $otherFramework = \App\Models\Framework::factory()->create();
    $assessment = \App\Models\Assessment::factory()->create([
        'framework_id' => $framework->id,
        'user_id' => $owner->user_id,
        'submitted_at' => now(),
    ]);

    \Barryvdh\DomPDF\Facade\Pdf::shouldReceive('loadView->output')->once()->andReturn('%PDF-1.7');
    config(['app.pdf_engine' => 'dompdf']);

    $this->actingAs($otherUser)
        ->post(route('assessment-report-pdf', [$framework->id, $assessment->id]))
        ->assertNotFound();

    $this->actingAs($owner)
        ->post(route('assessment-report-pdf', [$otherFramework->id, $assessment->id]))
        ->assertNotFound();

    $this->actingAs($owner)
        ->post(route('assessment-report-pdf', [$framework->id, $assessment->id]))
        ->assertOk();
})->uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

it('shows 360 comments in the PDF for competencies the user did not answer', function () {
    $owner = makeAuthUser(['user_id' => 1000000000]);
    $this->actingAs($owner);
    config(['app.show_rater_comments' => true]);

    $framework = \App\Models\Framework::factory()->create();
    $nodeType = \App\Models\NodeType::factory()->create();
    $standard = \App\Models\Node::factory()->create([
        'framework_id' => $framework->id,
        'node_type_id' => $nodeType->id,
        'parent_id' => null,
        'order' => 1,
    ]);
    $competency = \App\Models\Node::factory()->create([
        'framework_id' => $framework->id,
        'node_type_id' => $nodeType->id,
        'parent_id' => $standard->id,
        'order' => 1,
    ]);
    $question = \App\Models\Question::factory()->create([
        'node_id' => $competency->id,
        'scale_id' => \App\Models\Scale::factory()->create()->id,
        'response_type' => \App\Enums\ResponseType::TYPE_TEXTAREA->value,
    ]);
    $assessment = \App\Models\Assessment::factory()->create([
        'framework_id' => $framework->id,
        'user_id' => $owner->user_id,
        'submitted_at' => now(),
    ]);

    \App\Models\Rater::factory()->create(['subject_id' => $owner->user_id]);
    $manager = \App\Models\Rater::factory()->create(['subject_id' => $owner->user_id]);
    $manager->assessments()->attach($assessment->id, [
        'type' => \App\Enums\RaterType::Manager->value,
        'submitted_at' => now(),
    ]);
    \App\Models\Response::factory()->create([
        'assessment_id' => $assessment->id,
        'rater_id' => $manager->id,
        'question_id' => $question->id,
        'scale_option_id' => null,
        'textarea' => 'Manager only comment',
    ]);

    $service = new \App\Services\AssessmentReportService($framework->id, $assessment->id);
    $buildPdfData = new ReflectionMethod(AssessmentReportPdfController::class, 'buildPdfData');
    $request = \Illuminate\Http\Request::create('/');
    $request->setUserResolver(fn () => $owner);

    foreach (['pdf.assessment-report' => false, 'pdf.gotenberg-assessment-report' => true] as $view => $forGotenberg) {
        $data = $buildPdfData->invoke(new AssessmentReportPdfController(), $service, $request, $forGotenberg);

        expect($data['responses'])->toBeEmpty()
            ->and(view($view, $data)->render())->toContain('360 feedback:', 'Manager only comment');
    }
})->uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

it('blocks the PDF report and 360 comments while an external assessor is still drafting', function () {
    $owner = makeAuthUser(['user_id' => 1000000000]);
    config(['app.show_rater_comments' => true, 'app.pdf_engine' => 'dompdf']);

    $framework = \App\Models\Framework::factory()->create();
    $nodeType = \App\Models\NodeType::factory()->create();
    $competency = \App\Models\Node::factory()->create([
        'framework_id' => $framework->id,
        'node_type_id' => $nodeType->id,
    ]);
    $question = \App\Models\Question::factory()->create([
        'node_id' => $competency->id,
        'scale_id' => \App\Models\Scale::factory()->create()->id,
        'response_type' => \App\Enums\ResponseType::TYPE_TEXTAREA->value,
    ]);
    $assessment = \App\Models\Assessment::factory()->create([
        'framework_id' => $framework->id,
        'user_id' => $owner->user_id,
        'submitted_at' => now(),
    ]);

    $pendingRater = \App\Models\Rater::factory()->create(['subject_id' => $owner->user_id]);
    $pendingRater->assessments()->attach($assessment->id, [
        'type' => \App\Enums\RaterType::Peer->value,
        'submitted_at' => null,
    ]);
    \App\Models\Response::factory()->create([
        'assessment_id' => $assessment->id,
        'rater_id' => $pendingRater->id,
        'question_id' => $question->id,
        'scale_option_id' => null,
        'textarea' => 'Draft comment',
    ]);

    $this->actingAs($owner)
        ->post(route('assessment-report-pdf', [$framework->id, $assessment->id]))
        ->assertNotFound();

    expect((new \App\Services\AssessmentReportService($framework->id, $assessment->id))->raterCommentsByNode())
        ->toBeEmpty();
})->uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);
