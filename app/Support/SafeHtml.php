<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Sanitises admin-authored rich text before it is output unescaped,
 * removing scripts, event handlers and dangerous URLs while keeping formatting.
 */
class SafeHtml
{
    private static ?HtmlSanitizer $sanitizer = null;

    public static function clean(?string $html): string
    {
        if ($html === null || $html === '') {
            return '';
        }

        return self::sanitizer()->sanitize($html);
    }

    private static function sanitizer(): HtmlSanitizer
    {
        return self::$sanitizer ??= new HtmlSanitizer(
            (new HtmlSanitizerConfig)
                ->allowSafeElements()
                ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
                ->allowRelativeLinks()
                ->allowMediaSchemes(['http', 'https', 'data'])
                ->allowRelativeMedias()
                ->allowAttribute('class', '*')
                ->allowAttribute('style', '*')
                ->allowAttribute('target', 'a')
                // Used by Filament rich editor merge tags and custom blocks.
                ->allowAttribute('data-type', '*')
                ->allowAttribute('data-id', '*')
                ->allowAttribute('data-config', '*')
                ->allowAttribute('data-color', '*')
                ->withMaxInputLength(1_000_000)
        );
    }
}
