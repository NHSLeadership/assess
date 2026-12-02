<?php

use App\Support\SafeHtml;

it('removes script and event handler payloads from admin HTML', function () {
    $html = SafeHtml::clean(
        '<p>Hi</p><script>alert(1)</script><script type="text/php">system("id");</script>'
        .'<img src="x" onerror="alert(1)"><a href="javascript:alert(1)">x</a>'
    );

    expect($html)->toContain('<p>Hi</p>')
        ->not->toContain('<script')
        ->not->toContain('onerror')
        ->not->toContain('javascript:');
});

it('keeps formatting and rich editor merge tags', function () {
    $html = '<p style="text-align:center">Hello <span data-type="mergeTag" data-id="userName"></span></p>';

    expect(SafeHtml::clean($html))->toBe($html);
});
