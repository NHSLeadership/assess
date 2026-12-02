<?php

use App\Http\Controllers\AssessmentReportPdfController;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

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

it('does not render the PDF report for an assessment belonging to another user', function () {
    $framework = App\Models\Framework::factory()->create();
    $assessment = App\Models\Assessment::factory()->create([
        'framework_id' => $framework->id,
        'user_id' => '2000000000',
        'submitted_at' => now(),
    ]);

    $this->actingAs(makeAuthUser(['user_id' => '1000000000']))
        ->post(route('assessment-report-pdf', [
            'frameworkId' => $framework->id,
            'assessmentId' => $assessment->id,
        ]))
        ->assertNotFound();
});

it('does not render the PDF report for an unsubmitted assessment', function () {
    $user = makeAuthUser(['user_id' => '1000000000']);
    $framework = App\Models\Framework::factory()->create();
    $assessment = App\Models\Assessment::factory()->create([
        'framework_id' => $framework->id,
        'user_id' => $user->user_id,
        'submitted_at' => null,
    ]);

    $this->actingAs($user)
        ->post(route('assessment-report-pdf', [
            'frameworkId' => $framework->id,
            'assessmentId' => $assessment->id,
        ]))
        ->assertNotFound();
});

it('only accepts inline PNG data URIs for chart images', function (mixed $input, bool $accepted) {
    $method = new ReflectionMethod(AssessmentReportPdfController::class, 'sanitiseChartImage');
    $result = $method->invoke(new AssessmentReportPdfController(), $input);

    expect($result)->toBe($accepted ? $input : null);
})->with([
    'png data uri' => ['data:image/png;base64,iVBORw0KGgo=', true],
    'local file' => ['/etc/passwd', false],
    'file scheme' => ['file:///var/www/.env', false],
    'internal url' => ['http://169.254.169.254/latest/meta-data/', false],
    'svg data uri' => ['data:image/svg+xml;base64,PHN2Zz4=', false],
    'html injection' => ['data:image/png;base64,AA" onerror="x', false],
    'non-string' => [['x'], false],
]);
