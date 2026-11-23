<?php

namespace Belveb\Absence;

use Bitrix\Main\Data\Cache;
use Bitrix\Main\DB\SqlQueryException;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Type\Date;

Loc::loadMessages(__FILE__);

/**
 * Read-only public list of hr and up absences. Own sick leave stays off the board.
 */
final class Board
{
    private const CACHE_TTL = 3600;

    private const CACHE_DIR = '/belveb/absence/board';

    /** @var array<string, string> */
    private const BADGES = [
        'sick' => 'BELVEB_ABSENCE_BADGE_SICK',
        'vacation' => 'BELVEB_ABSENCE_BADGE_VACATION',
        'trip' => 'BELVEB_ABSENCE_BADGE_TRIP',
        'training' => 'BELVEB_ABSENCE_BADGE_TRAINING',
        'other' => 'BELVEB_ABSENCE_BADGE_OTHER',
    ];

    public static function forget(): void
    {
        Cache::createInstance()->cleanDir(self::CACHE_DIR);
    }

    public static function onUserChanged(mixed ...$payload): void
    {
        self::forget();
    }

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public static function list(array $params): array
    {
        $userId = array_key_exists('userId', $params) ? (int) $params['userId'] : null;
        if (!Access::canView($userId)) {
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_DENIED'));
        }

        $query = self::query($params);
        try {
            return self::cached($query);
        } catch (AbsenceException $exception) {
            if (!$exception->storage) {
                throw $exception;
            }

            return self::empty($query, false);
        } catch (SqlQueryException) {
            return self::empty($query, false);
        }
    }

    /**
     * @param array{date: string, period: string, q: string} $query
     * @return array<string, mixed>
     */
    private static function cached(array $query): array
    {
        $key = md5($query['date'] . '|' . $query['period'] . '|' . mb_strtolower($query['q']));
        $cache = Cache::createInstance();
        if ($cache->initCache(self::CACHE_TTL, $key, self::CACHE_DIR)) {
            $cached = $cache->getVars();
            if (is_array($cached)) {
                return $cached;
            }
        }

        $payload = self::build($query);
        if ($cache->startDataCache()) {
            $cache->endDataCache($payload);
        }

        return $payload;
    }

    /**
     * @param array{date: string, period: string, q: string} $query
     * @return array<string, mixed>
     */
    private static function build(array $query): array
    {
        $selected = Period::fromMixed($query['date']) ?? Period::today();
        $window = Period::window($selected, $query['period']);
        $rows = self::rows($window['from'], $window['to']);
        $items = self::items($rows, $selected, $query['q']);

        return [
            'ready' => true,
            'today' => Period::iso(Period::today()),
            'date' => Period::iso($selected),
            'period' => $query['period'],
            'q' => $query['q'],
            'total' => count($items),
            'items' => $items,
        ];
    }

    /**
     * @param array<string, mixed> $params
     * @return array{date: string, period: string, q: string}
     */
    private static function query(array $params): array
    {
        $date = Period::fromMixed($params['date'] ?? null) ?? Period::today();
        $period = ($params['period'] ?? '') === 'week' ? 'week' : 'today';
        $q = trim((string) ($params['q'] ?? ''));
        if (mb_strlen($q) > 100) {
            $q = mb_substr($q, 0, 100);
        }

        return [
            'date' => Period::iso($date),
            'period' => $period,
            'q' => $q,
        ];
    }

    /**
     * @param array{date: string, period: string, q: string} $query
     * @return array<string, mixed>
     */
    private static function empty(array $query, bool $ready): array
    {
        $date = Period::fromMixed($query['date']) ?? Period::today();

        return [
            'ready' => $ready,
            'today' => Period::iso(Period::today()),
            'date' => Period::iso($date),
            'period' => $query['period'],
            'q' => $query['q'],
            'total' => 0,
            'items' => [],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function rows(Date $from, Date $to): array
    {
        $sources = [
            Enums::id('UF_SOURCE', 'hr'),
            Enums::id('UF_SOURCE', 'up'),
        ];
        $list = AbsenceTable::getList([
            'filter' => [
                '@UF_SOURCE' => $sources,
                '<=UF_DATE_FROM' => $to,
                [
                    'LOGIC' => 'OR',
                    ['>=UF_DATE_TO' => $from],
                    ['=UF_DATE_TO' => null],
                ],
                [
                    'LOGIC' => 'OR',
                    ['!=UF_ACTIVE' => 0],
                    ['=UF_ACTIVE' => null],
                ],
            ],
        ]);
        $rows = [];
        while ($row = $list->fetch()) {
            if (!is_array($row) || !self::shown($row)) {
                continue;
            }
            $start = Period::fromMixed($row['UF_DATE_FROM'] ?? null);
            if ($start === null || !Period::overlaps($start, Period::fromMixed($row['UF_DATE_TO'] ?? null), $from, $to)) {
                continue;
            }
            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function shown(array $row): bool
    {
        if (!array_key_exists('UF_ACTIVE', $row) || $row['UF_ACTIVE'] === null || $row['UF_ACTIVE'] === '') {
            return true;
        }

        return (int) $row['UF_ACTIVE'] !== 0;
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    private static function items(array $rows, Date $selected, string $q): array
    {
        $ids = [];
        foreach ($rows as $row) {
            $ids[] = (int) ($row['UF_USER_ID'] ?? 0);
            $ids[] = (int) ($row['UF_SUBSTITUTE'] ?? 0);
        }
        $people = Person::load($ids, 96);
        $staff = array_fill_keys(Person::staffIds($ids), true);
        $needle = mb_strtolower($q);
        $items = [];
        foreach ($rows as $row) {
            $userId = (int) ($row['UF_USER_ID'] ?? 0);
            $person = $people[$userId] ?? null;
            if ($person === null || !isset($staff[$userId]) || $person['dismissed'] === true) {
                continue;
            }
            if ($needle !== '' && !self::matches($person, $needle)) {
                continue;
            }
            $items[] = self::item($row, $person, $people, $selected);
        }
        usort($items, [self::class, 'compare']);

        return $items;
    }

    /**
     * @param array<string, mixed> $person
     */
    private static function matches(array $person, string $needle): bool
    {
        $parts = [
            (string) $person['name'],
            (string) $person['lastName'],
            (string) $person['firstName'],
            (string) $person['secondName'],
            (string) $person['email'],
            (string) $person['department'],
        ];
        foreach ($person['phones'] as $phone) {
            $parts[] = (string) $phone;
        }
        $haystack = mb_strtolower(implode("\n", $parts));

        return mb_stripos($haystack, $needle) !== false;
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, mixed> $person
     * @param array<int, array<string, mixed>> $people
     * @return array<string, mixed>
     */
    private static function item(array $row, array $person, array $people, Date $selected): array
    {
        $start = Period::fromMixed($row['UF_DATE_FROM'] ?? null) ?? $selected;
        $end = Period::fromMixed($row['UF_DATE_TO'] ?? null);
        $typeId = (int) ($row['UF_TYPE'] ?? 0);
        $type = Enums::xml($typeId);
        $caption = Period::caption($selected, $start, $end);
        $scope = Enums::xml((int) ($row['UF_SCOPE'] ?? 0));
        if ($scope !== 'full' && $scope !== 'partial') {
            $scope = '';
        }
        $substituteId = (int) ($row['UF_SUBSTITUTE'] ?? 0);
        $substitute = $people[$substituteId] ?? null;
        if ($substitute === null || $substitute['active'] !== true || $substitute['dismissed'] === true) {
            $substitute = null;
            $scope = '';
        }
        $scopeText = trim((string) ($row['UF_SCOPE_TEXT'] ?? ''));

        return [
            'id' => (int) $row['ID'],
            'type' => $type,
            'typeXml' => $type,
            'typeLabel' => self::badge($type, trim((string) ($row['UF_TYPE_TITLE'] ?? ''))),
            'start' => Period::iso($start),
            'end' => $end === null ? '' : Period::iso($end),
            'startLabel' => $start->format('d.m.Y') . ' г.',
            'endLabel' => $end === null ? '' : $end->format('d.m.Y') . ' г.',
            'periodLabel' => Period::label($start, $end),
            'caption' => $caption['text'],
            'captionKind' => $caption['kind'],
            'captionDays' => $caption['days'],
            'acting' => $substitute !== null && (int) ($row['UF_ACTING'] ?? 0) === 1,
            'scope' => $scope,
            'scopeLabel' => self::scopeLabel($scope, $scopeText),
            'orderLabel' => self::orderLabel($row),
            'person' => Person::publish($person),
            'substitute' => $substitute === null ? null : Person::publish($substitute),
        ];
    }

    private static function badge(string $type, string $title): string
    {
        if ($type === 'other' && $title !== '') {
            return $title;
        }
        $code = self::BADGES[$type] ?? self::BADGES['other'];

        return self::phrase($code);
    }

    private static function scopeLabel(string $scope, string $text): string
    {
        if ($scope === 'full') {
            return self::phrase('BELVEB_ABSENCE_SCOPE_FULL');
        }
        if ($scope === 'partial' && $text !== '') {
            return self::phrase('BELVEB_ABSENCE_SCOPE_PARTIAL', ['#TEXT#' => $text]);
        }

        return '';
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function orderLabel(array $row): string
    {
        $num = trim((string) ($row['UF_ORDER_NUM'] ?? ''));
        $date = Period::fromMixed($row['UF_ORDER_DATE'] ?? null);
        $text = trim((string) ($row['UF_ORDER_TEXT'] ?? ''));
        $head = '';
        if ($num !== '') {
            $head = '№ ' . $num;
        }
        if ($date !== null) {
            $head = trim($head . ' от ' . $date->format('d.m.Y'));
        }
        if ($text === '') {
            return $head;
        }
        if ($head === '') {
            return $text;
        }

        return $head . ' — ' . $text;
    }

    /**
     * @param array<string, mixed> $left
     * @param array<string, mixed> $right
     */
    private static function compare(array $left, array $right): int
    {
        $leftEmpty = (string) $left['end'] === '';
        $rightEmpty = (string) $right['end'] === '';
        if ($leftEmpty !== $rightEmpty) {
            return $leftEmpty ? 1 : -1;
        }
        if (!$leftEmpty && (string) $left['end'] !== (string) $right['end']) {
            return (string) $left['end'] <=> (string) $right['end'];
        }
        $leftPerson = is_array($left['person']) ? $left['person'] : [];
        $rightPerson = is_array($right['person']) ? $right['person'] : [];
        foreach (['lastName', 'firstName', 'secondName'] as $key) {
            $order = strcmp((string) ($leftPerson[$key] ?? ''), (string) ($rightPerson[$key] ?? ''));
            if ($order !== 0) {
                return $order;
            }
        }

        return ((int) $left['id']) <=> ((int) $right['id']);
    }

    /**
     * @param array<string, string> $replace
     */
    private static function phrase(string $code, array $replace = []): string
    {
        $message = Loc::getMessage($code, $replace);

        return is_string($message) && $message !== '' ? $message : $code;
    }
}
