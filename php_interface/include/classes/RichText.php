<?php

namespace Belveb;

/**
 * Keeps a small set of tags from editor HTML and drops scripts and event handlers.
 */
final class RichText
{
    public static function clean(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }

        $html = preg_replace('#<(script|style|iframe|object|embed|form)\b[^>]*>.*?</\1>#is', '', $html) ?? '';
        $html = strip_tags($html, '<p><br><strong><b><em><i><u><a><ul><ol><li><h2><h3><span>');
        $html = preg_replace('/\s+on\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html) ?? '';
        $html = preg_replace('/\s+style\s*=\s*("[^"]*"|\'[^\']*\')/i', '', $html) ?? '';

        return preg_replace_callback('/<a\b([^>]*)>/i', static function (array $match): string {
            if (preg_match('/href\s*=\s*("|\')(.*?)\1/i', $match[1], $href) !== 1) {
                return '<a>';
            }
            $url = $href[2];
            if (preg_match('#^(https?://|/)#i', $url) !== 1) {
                return '<a>';
            }
            $blank = preg_match('/target\s*=\s*("|\')_blank\1/i', $match[1]) === 1;
            $safe = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');

            return '<a href="' . $safe . '"' . ($blank ? ' target="_blank" rel="noopener noreferrer"' : '') . '>';
        }, $html) ?? '';
    }
}
