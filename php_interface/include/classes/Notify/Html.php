<?php

namespace Belveb\Notify;

final class Html
{
    public static function clean(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }

        $sanitizer = new \CBXSanitizer();
        $sanitizer->DelAllTags();
        $sanitizer->AddTags([
            'a' => ['href', 'target', 'rel'],
            'b' => [],
            'strong' => [],
            'i' => [],
            'em' => [],
            'u' => [],
            'br' => [],
            'p' => [],
            'ul' => [],
            'ol' => [],
            'li' => [],
        ]);
        $sanitizer->ApplyDoubleEncode(false);
        $clean = trim($sanitizer->SanitizeHtml($html));
        if ($clean === '') {
            return '';
        }

        return self::links($clean);
    }

    private static function links(string $html): string
    {
        $replaced = preg_replace_callback(
            '/<a\s([^>]*)>/iu',
            static function (array $match): string {
                $attrs = $match[1];
                if (preg_match('/href\s*=\s*(["\'])(.*?)(\1)/iu', $attrs, $href) !== 1) {
                    return '<a ' . trim($attrs) . '>';
                }
                $url = html_entity_decode($href[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if (!self::allowedHref($url)) {
                    $attrs = trim((string) preg_replace('/\s*href\s*=\s*(["\']).*?\1/iu', '', $attrs));

                    return $attrs === '' ? '<a>' : '<a ' . $attrs . '>';
                }
                if (preg_match('#^https?://#i', $url) === 1) {
                    $attrs = (string) preg_replace('/\s*(target|rel)\s*=\s*(["\']).*?\2/iu', '', $attrs);
                    $attrs = trim($attrs . ' target="_blank" rel="noopener noreferrer"');
                }

                return '<a ' . $attrs . '>';
            },
            $html
        );

        return is_string($replaced) ? $replaced : $html;
    }

    private static function allowedHref(string $url): bool
    {
        $url = trim($url);
        if ($url === '') {
            return false;
        }
        if (str_starts_with($url, '/')) {
            return !str_starts_with($url, '//');
        }
        $lower = strtolower($url);

        return str_starts_with($lower, 'http://')
            || str_starts_with($lower, 'https://')
            || str_starts_with($lower, 'mailto:');
    }
}
