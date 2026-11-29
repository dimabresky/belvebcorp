<?php

namespace Belveb\Auth;

use Bitrix\Main\UserConsent\Agreement;
use Bitrix\Main\UserConsent\Internals\AgreementTable;

final class Consents
{
    /**
     * @return list<array{id: int, before: string, link: string, after: string, url: string}>
     */
    public static function rows(): array
    {
        try {
            return self::loadRows();
        } catch (\Throwable $exception) {
            $message = $exception->getMessage();
            if ($message !== '') {
                AddMessage2Log($message, 'belveb.consent');
            }

            return [];
        }
    }

    /**
     * @return list<array{id: int, before: string, link: string, after: string, url: string}>
     */
    private static function loadRows(): array
    {
        $list = AgreementTable::getList([
            'filter' => ['=ACTIVE' => 'Y'],
            'select' => ['ID', 'CODE'],
            'order' => ['ID' => 'ASC'],
        ]);
        $rows = [];
        while ($item = $list->fetch()) {
            $id = (int) ($item['ID'] ?? 0);
            if ($id < 1) {
                continue;
            }
            $agreement = new Agreement($id);
            if ($agreement->hasErrors()) {
                continue;
            }
            $parts = self::parts((string) $agreement->getLabel());
            $rows[] = [
                'id' => $id,
                'code' => trim((string) ($item['CODE'] ?? '')),
                'before' => $parts['before'],
                'link' => $parts['link'],
                'after' => $parts['after'],
                'url' => self::url((string) ($agreement->getUrl() ?? '')),
            ];
        }

        return $rows;
    }

    /**
     * @return list<int>
     */
    public static function ids(): array
    {
        $ids = [];
        foreach (self::rows() as $row) {
            $ids[] = $row['id'];
        }

        return $ids;
    }

    /**
     * @return array<string, int>
     */
    public static function codeMap(): array
    {
        $map = [];
        foreach (self::rows() as $row) {
            $code = trim((string) ($row['code'] ?? ''));
            $id = (int) ($row['id'] ?? 0);
            if ($code !== '' && $id > 0) {
                $map[$code] = $id;
            }
        }

        return $map;
    }

    /**
     * @param list<int|string> $active
     * @param list<int|string> $posted
     */
    public static function same(array $active, array $posted): bool
    {
        $left = self::numbers($active);
        $right = self::numbers($posted);
        sort($left);
        sort($right);

        return $left === $right;
    }

    /**
     * Detailed agreements are optional. An id outside the active list is refused.
     *
     * @param list<int|string> $active
     * @param list<int|string> $posted
     * @return list<int>|null
     */
    public static function chosen(array $active, array $posted): ?array
    {
        $allowed = array_flip(self::numbers($active));
        $chosen = self::numbers($posted);
        foreach ($chosen as $id) {
            if (!isset($allowed[$id])) {
                return null;
            }
        }
        sort($chosen);

        return $chosen;
    }

    /**
     * @return array{before: string, link: string, after: string}
     */
    public static function parts(string $label): array
    {
        $chunks = explode('%', $label, 3);
        if (count($chunks) < 3) {
            return ['before' => $label, 'link' => '', 'after' => ''];
        }

        return [
            'before' => $chunks[0],
            'link' => $chunks[1],
            'after' => $chunks[2],
        ];
    }

    /**
     * @param list<int|string> $ids
     * @return list<int>
     */
    private static function numbers(array $ids): array
    {
        $out = [];
        foreach ($ids as $id) {
            $number = (int) $id;
            if ($number > 0) {
                $out[$number] = $number;
            }
        }

        return array_values($out);
    }

    private static function url(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }
        if (preg_match('#^https?://#i', $url) === 1) {
            return $url;
        }
        if ($url[0] === '/' && !str_starts_with($url, '//')) {
            return $url;
        }

        return '';
    }
}
