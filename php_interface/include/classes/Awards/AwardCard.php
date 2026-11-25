<?php

namespace Belveb\Awards;

use Bitrix\Main\Type\Date;
use Bitrix\Main\Type\DateTime;

/**
 * Public JSON for a card, banner or tab. Keys are a whitelist.
 */
final class AwardCard
{
    /**
     * @param array<string, mixed> $row
     * @param array<string, mixed> $category
     * @param array<string, mixed> $avatarView
     * @return array{id: int, name: string, position: string, department: string, badge: string, badgeIcon: string, code: string, cardBg: string, avatar: array<string, mixed>}
     */
    public static function public(array $row, array $category, array $avatarView): array
    {
        $code = trim((string) ($category['code'] ?? ''));
        if ($code === '') {
            $code = 'default';
        }
        $avatar = $avatarView;
        $photoId = (int) ($row['PHOTO_ID'] ?? 0);
        if ($photoId > 0) {
            $resized = \CFile::ResizeImageGet(
                $photoId,
                ['width' => AwardReader::PHOTO_SIZE, 'height' => AwardReader::PHOTO_SIZE],
                BX_RESIZE_IMAGE_EXACT
            );
            $src = is_array($resized) ? (string) ($resized['src'] ?? '') : '';
            if ($src !== '' && !str_contains($src, '..')) {
                $avatar['photo'] = $src;
            }
        }

        return [
            'id' => (int) ($row['ID'] ?? 0),
            'name' => (string) ($row['SNAP_FULL_NAME'] ?? ''),
            'position' => (string) ($row['SNAP_POSITION'] ?? ''),
            'department' => (string) ($row['SNAP_DEPARTMENT'] ?? ''),
            'badge' => Categories::badge($category, isset($row['BADGE_TEXT']) ? (string) $row['BADGE_TEXT'] : null),
            'badgeIcon' => (string) ($category['labelImg'] ?? ''),
            'code' => $code,
            'cardBg' => (string) ($category['cardImg'] ?? ''),
            'avatar' => $avatar,
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, mixed> $category
     * @return array{id: int, type: string, badge: string, badgeIcon: string, code: string, year: int, date: string, reason: string, hasScan: bool}
     */
    public static function own(array $row, array $category): array
    {
        $code = trim((string) ($category['code'] ?? ''));
        if ($code === '') {
            $code = 'default';
        }

        return [
            'id' => (int) ($row['ID'] ?? 0),
            'type' => (string) ($category['name'] ?? ''),
            'badge' => Categories::badge($category, isset($row['BADGE_TEXT']) ? (string) $row['BADGE_TEXT'] : null),
            'badgeIcon' => (string) ($category['labelImg'] ?? ''),
            'code' => $code,
            'year' => (int) ($row['AWARD_YEAR'] ?? 0),
            'date' => self::date($row['AWARDED_AT'] ?? null),
            'reason' => trim((string) ($row['REASON'] ?? '')),
            'hasScan' => (int) ($row['SCAN_ID'] ?? 0) > 0,
        ];
    }

    /**
     * @param array<string, mixed> $category
     * @return array{title: string, tizer: string, textHtml: string, image: string}
     */
    public static function banner(array $category): array
    {
        $title = trim((string) ($category['bannerTitle'] ?? ''));
        if ($title === '') {
            $title = (string) ($category['name'] ?? '');
        }
        $text = (string) ($category['bannerText'] ?? '');
        $type = strtolower((string) ($category['bannerTextType'] ?? 'text'));
        if ($type === 'html') {
            $textHtml = $text;
        } else {
            $textHtml = $text === '' ? '' : nl2br(htmlspecialcharsbx($text));
        }

        return [
            'title' => $title,
            'tizer' => (string) ($category['bannerTizer'] ?? ''),
            'textHtml' => $textHtml,
            'image' => (string) ($category['bannerImg'] ?? ''),
        ];
    }

    /**
     * @param array<string, mixed> $category
     * @return array{code: string, name: string, url: string}
     */
    public static function tab(array $category, string $pageUrl): array
    {
        $code = (string) ($category['code'] ?? '');
        $sep = str_contains($pageUrl, '?') ? '&' : '?';

        return [
            'code' => $code,
            'name' => (string) ($category['name'] ?? ''),
            'url' => $pageUrl . $sep . 'tab=' . rawurlencode($code),
        ];
    }

    private static function date(mixed $value): string
    {
        if ($value instanceof DateTime || $value instanceof Date) {
            return (string) FormatDate('j F Y', $value->getTimestamp());
        }

        return '';
    }
}
