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
        $html = strip_tags($html, '<p><br><strong><b><em><i><u><a><ul><ol><li><h1><h2><h3><h4><h5><h6><span><img>');
        $html = preg_replace('/<(p|br|strong|b|em|i|u|ul|ol|li|h1|h2|h3|h4|h5|h6|span)\b[^>]*>/i', '<$1>', $html) ?? '';
        $html = preg_replace_callback('/<img\b([^>]*)>/i', static function (array $match): string {
            if (preg_match('/(?:^|\s)src\s*=\s*("|\')(.*?)\1/i', $match[1], $src) !== 1) {
                return '';
            }
            $url = html_entity_decode($src[2], ENT_QUOTES, 'UTF-8');
            if (str_contains($url, '..') || preg_match('#^(?:/upload/|https://)#i', $url) !== 1) {
                return '';
            }
            $safe = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
            $alt = '';
            if (preg_match('/(?:^|\s)alt\s*=\s*("|\')(.*?)\1/i', $match[1], $altMatch) === 1) {
                $altText = htmlspecialchars(html_entity_decode($altMatch[2], ENT_QUOTES, 'UTF-8'), ENT_QUOTES, 'UTF-8');
                $alt = ' alt="' . $altText . '"';
            }

            return '<img src="' . $safe . '"' . $alt . '>';
        }, $html) ?? '';

        return preg_replace_callback('/<a\b([^>]*)>/i', static function (array $match): string {
            if (preg_match('/href\s*=\s*("|\')(.*?)\1/i', $match[1], $href) !== 1) {
                return '<a>';
            }
            $url = $href[2];
            if (preg_match('#^(https?://|/(?!/))#i', $url) !== 1) {
                return '<a>';
            }
            $blank = preg_match('/target\s*=\s*("|\')_blank\1/i', $match[1]) === 1;
            $safe = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');

            return '<a href="' . $safe . '"' . ($blank ? ' target="_blank" rel="noopener noreferrer"' : '') . '>';
        }, $html) ?? '';
    }
}
