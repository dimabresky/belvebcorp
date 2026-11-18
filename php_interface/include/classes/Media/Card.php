<?php

namespace Belveb\Media;

use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

/**
 * One card of the list: a folder or an album look the same.
 */
final class Card
{
    public const BASE_URL = '/employers/media/';

    /**
     * @param array<string, mixed> $entry a Catalog entry
     * @return array{id: int, kind: string, title: string, url: string, cover: array{src: string, width: int, height: int}|null, badge: string, date: string, location: string, photos: int}
     */
    public static function build(array $entry): array
    {
        $isFolder = $entry['kind'] === 'folder';

        return [
            'id' => (int) $entry['id'],
            'kind' => (string) $entry['kind'],
            'title' => (string) $entry['name'],
            'url' => self::url($isFolder, (string) $entry['code']),
            'cover' => Covers::card((int) $entry['cover']),
            'badge' => (string) $entry['typeLabel'],
            'date' => self::dateText((string) $entry['date']),
            'location' => (string) $entry['location'],
            'photos' => $isFolder ? 0 : (int) $entry['photos'],
        ];
    }

    public static function url(bool $isFolder, string $code): string
    {
        $code = rawurlencode($code);

        return $isFolder ? self::BASE_URL . $code . '/' : self::BASE_URL . 'album/' . $code . '/';
    }

    /**
     * "2026-07-18" -> "18 июля 2026".
     */
    public static function dateText(string $day): string
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $day);
        if ($date === false) {
            return '';
        }

        return $date->format('j') . ' ' . Loc::getMessage('BELVEB_MEDIA_MONTH_' . $date->format('n')) . ' ' . $date->format('Y');
    }
}
