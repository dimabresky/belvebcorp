<?php

namespace Belveb;

/**
 * Sanitizes HTML from the visual editor with Bitrix CBXSanitizer.
 * Low level keeps alignment, color, tables and images, and drops scripts.
 */
final class RichText
{
    public static function clean(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }

        $sanitizer = new \CBXSanitizer();
        $sanitizer->SetLevel(\CBXSanitizer::SECURE_LEVEL_LOW);
        $sanitizer->ApplyDoubleEncode(false);

        return trim($sanitizer->SanitizeHtml($html));
    }
}
