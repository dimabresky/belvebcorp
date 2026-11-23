<?php

namespace Belveb\Absence;

use Belveb\People\Search;
use Bitrix\Main\DB\SqlQueryException;
use Bitrix\Main\Type\Date;

final class AdminQuery
{
    /** @var list<string> */
    private const SORT = [
        'ID',
        'UF_DATE_FROM',
        'UF_DATE_TO',
        'UF_DATE_UPDATE',
        'UF_DATE_CREATE',
        'UF_USER_ID',
        'UF_TYPE',
        'UF_SOURCE',
        'UF_ACTIVE',
    ];

    public static function ready(): bool
    {
        try {
            AbsenceTable::getList([
                'select' => ['ID', 'UF_ACTIVE', 'UF_SOURCE'],
                'limit' => 1,
            ])->fetch();
            Enums::id('UF_TYPE', 'vacation');

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * @param array<string, mixed> $filter
     * @return array{items: list<array<string, mixed>>, total: int, ready: bool}
     */
    public static function list(array $filter, int $offset, int $limit, string $sortBy, string $sortDir): array
    {
        if (!self::ready()) {
            return ['items' => [], 'total' => 0, 'ready' => false];
        }
        if (!in_array($sortBy, self::SORT, true)) {
            $sortBy = 'UF_DATE_FROM';
        }
        $sortDir = strtoupper($sortDir) === 'ASC' ? 'ASC' : 'DESC';
        $order = [$sortBy => $sortDir];
        if ($sortBy !== 'ID') {
            $order['ID'] = 'DESC';
        }
        try {
            $orm = self::orm($filter);
            $total = AbsenceTable::getCount($orm);
            $rows = AbsenceTable::getList([
                'filter' => $orm,
                'order' => $order,
                'limit' => max(1, $limit),
                'offset' => max(0, $offset),
            ])->fetchAll();
        } catch (SqlQueryException) {
            return ['items' => [], 'total' => 0, 'ready' => false];
        } catch (AbsenceException $exception) {
            if ($exception->storage) {
                return ['items' => [], 'total' => 0, 'ready' => false];
            }

            return ['items' => [], 'total' => 0, 'ready' => true];
        }

        $items = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $typeId = (int) ($row['UF_TYPE'] ?? 0);
            $sourceId = (int) ($row['UF_SOURCE'] ?? 0);
            $row['TYPE_XML'] = Enums::xml($typeId);
            $row['TYPE_LABEL'] = Enums::label($typeId);
            $row['SOURCE_XML'] = Enums::xml($sourceId);
            $items[] = $row;
        }

        return ['items' => $items, 'total' => $total, 'ready' => true];
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<int>
     */
    public static function ids(array $filter, int $offset, int $limit): array
    {
        $listed = self::list($filter, $offset, $limit, 'ID', 'ASC');
        $ids = [];
        foreach ($listed['items'] as $row) {
            $ids[] = (int) $row['ID'];
        }

        return $ids;
    }

    /**
     * shortcut: a name matches at most 100 people, the same limit as the picker.
     *
     * @param array<string, mixed> $filter
     * @return array<string, mixed>
     */
    private static function orm(array $filter): array
    {
        $orm = [];
        $userIds = self::people((string) ($filter['employee'] ?? ''));
        if ($userIds === []) {
            $orm['=ID'] = 0;
        } elseif ($userIds !== null) {
            $orm['@UF_USER_ID'] = $userIds;
        }
        $substituteIds = self::people((string) ($filter['substitute'] ?? ''));
        if ($substituteIds === []) {
            $orm['=ID'] = 0;
        } elseif ($substituteIds !== null) {
            $orm['@UF_SUBSTITUTE'] = $substituteIds;
        }
        $type = trim((string) ($filter['type'] ?? ''));
        if ($type !== '') {
            $orm['=UF_TYPE'] = Enums::id('UF_TYPE', $type);
        }
        $source = trim((string) ($filter['source'] ?? ''));
        if ($source !== '') {
            $orm['=UF_SOURCE'] = Enums::id('UF_SOURCE', $source);
        }
        $active = (string) ($filter['active'] ?? '');
        if ($active === 'Y') {
            $orm[] = ['LOGIC' => 'OR', ['!=UF_ACTIVE' => 0], ['=UF_ACTIVE' => null]];
        } elseif ($active === 'N') {
            $orm['=UF_ACTIVE'] = 0;
        }
        $from = $filter['from'] ?? null;
        if ($from instanceof Date) {
            $orm[] = ['LOGIC' => 'OR', ['>=UF_DATE_TO' => $from], ['=UF_DATE_TO' => null]];
        }
        $to = $filter['to'] ?? null;
        if ($to instanceof Date) {
            $orm['<=UF_DATE_FROM'] = $to;
        }

        return $orm;
    }

    /**
     * Null means the field was empty. An empty list means nobody matched.
     *
     * @return list<int>|null
     */
    private static function people(string $query): ?array
    {
        $query = trim($query);
        if ($query === '') {
            return null;
        }
        $ids = [];
        foreach (Search::find($query) as $item) {
            $id = (int) ($item['id'] ?? 0);
            if ($id > 0) {
                $ids[] = $id;
            }
        }

        return $ids;
    }
}
