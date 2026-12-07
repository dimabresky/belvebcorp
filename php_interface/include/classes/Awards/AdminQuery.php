<?php

namespace Belveb\Awards;

use Bitrix\Iblock\ElementTable;
use Bitrix\Main\ORM\Fields\Relations\Reference;
use Bitrix\Main\ORM\Query\Join;
use Bitrix\Main\ORM\Query\Query;
use Bitrix\Main\Type\Date;

final class AdminQuery
{
    /** @var list<string> */
    private const SORT = [
        'ID',
        'AWARDED_AT',
        'AWARD_YEAR',
        'SNAP_FULL_NAME',
        'STATUS',
        'PUBLISHED_AT',
        'TYPE_ID',
        'CREATED_AT',
    ];

    /**
     * @param array<string, mixed> $filter
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public static function list(array $filter, int $offset, int $limit, string $sortBy, string $sortDir): array
    {
        $query = self::query($filter);
        if (!in_array($sortBy, self::SORT, true)) {
            $sortBy = 'AWARDED_AT';
        }
        $sortDir = strtoupper($sortDir) === 'ASC' ? 'ASC' : 'DESC';
        $order = [$sortBy => $sortDir];
        foreach (AwardTable::ORDER as $field => $direction) {
            if (!isset($order[$field])) {
                $order[$field] = $direction;
            }
        }
        $query->setOrder($order);
        $query->setOffset(max(0, $offset));
        $query->setLimit(max(1, min(200, $limit)));
        $query->countTotal(true);
        $result = $query->exec();

        return [
            'items' => $result->fetchAll(),
            'total' => (int) $result->getCount(),
        ];
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<int>
     */
    public static function ids(array $filter, int $offset, int $limit): array
    {
        $rows = self::query($filter)
            ->setSelect(['ID'])
            ->setOrder(['ID' => 'ASC'])
            ->setOffset(max(0, $offset))
            ->setLimit(max(1, min(100, $limit)))
            ->fetchAll();
        $ids = [];
        foreach ($rows as $row) {
            $id = (int) ($row['ID'] ?? 0);
            if ($id > 0) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    /**
     * @return list<int>
     */
    public static function years(): array
    {
        if (Categories::iblockId() === null) {
            return [];
        }
        $rows = AwardTable::getList([
            'select' => ['AWARD_YEAR'],
            'group' => ['AWARD_YEAR'],
            'order' => ['AWARD_YEAR' => 'DESC'],
        ]);
        $years = [];
        while ($row = $rows->fetch()) {
            $year = (int) ($row['AWARD_YEAR'] ?? 0);
            if ($year > 0) {
                $years[] = $year;
            }
        }

        return $years;
    }

    /**
     * @param array<string, mixed> $filter
     */
    private static function query(array $filter): Query
    {
        $iblockId = Categories::iblockId();
        $query = AwardTable::query();
        $select = [
            '*',
            'USER_ACTIVE' => 'USER.ACTIVE',
            'USER_PHOTO' => 'USER.PERSONAL_PHOTO',
        ];
        $dismiss = Employee::dismissField();
        if ($dismiss !== null) {
            $select['USER_DISMISS'] = 'USER.' . $dismiss;
        }
        if ($iblockId !== null) {
            $query->registerRuntimeField(
                (new Reference(
                    'CAT',
                    ElementTable::class,
                    Join::on('this.TYPE_ID', 'ref.ID')->where('ref.IBLOCK_ID', $iblockId)
                ))->configureJoinType(Join::TYPE_LEFT)
            );
            $select['CAT_NAME'] = 'CAT.NAME';
            $select['CAT_ACTIVE'] = 'CAT.ACTIVE';
            $select['CAT_ID'] = 'CAT.ID';
        }
        $query->setSelect($select);

        $typeId = $filter['typeId'] ?? null;
        if ($typeId === -1) {
            if ($iblockId === null) {
                $query->where('ID', 0);
            } else {
                $query->whereNull('CAT.ID');
            }
        } elseif (is_int($typeId) && $typeId > 0) {
            $query->where('TYPE_ID', $typeId);
        }
        $status = (string) ($filter['status'] ?? '');
        if (in_array($status, AwardTable::STATUSES, true)) {
            $query->where('STATUS', $status);
        }
        $year = (int) ($filter['year'] ?? 0);
        if ($year > 0) {
            $query->where('AWARD_YEAR', $year);
        }
        $employee = str_replace(['%', '_'], '', trim((string) ($filter['employee'] ?? '')));
        if ($employee !== '') {
            $employeeHex = strtolower($employee);
            $batchExact = preg_match('/^[a-f0-9]{32}$/', $employeeHex) === 1;
            $batchPrefix = !$batchExact && preg_match('/^[a-f0-9]{8,31}$/', $employeeHex) === 1;
            $isDigits = preg_match('/^\d+$/', $employee) === 1;
            if ($batchExact || $batchPrefix) {
                $or = Query::filter()->logic('or');
                if ($isDigits) {
                    $or->where('USER_ID', (int) $employee);
                    $or->where('SNAP_TAB_NUMBER', $employee);
                } else {
                    $or->whereLike('SNAP_FULL_NAME', '%' . $employee . '%');
                }
                if ($batchExact) {
                    $or->where('BATCH_ID', $employeeHex);
                } else {
                    $or->whereLike('BATCH_ID', $employeeHex . '%');
                }
                $query->where($or);
            } elseif ($isDigits) {
                $query->where(
                    Query::filter()
                        ->logic('or')
                        ->where('USER_ID', (int) $employee)
                        ->where('SNAP_TAB_NUMBER', $employee)
                );
            } else {
                $query->whereLike('SNAP_FULL_NAME', '%' . $employee . '%');
            }
        }
        $batchId = strtolower(trim((string) ($filter['batchId'] ?? '')));
        if (preg_match('/^[a-f0-9]{32}$/', $batchId) === 1) {
            $query->where('BATCH_ID', $batchId);
        } elseif (preg_match('/^[a-f0-9]{8,31}$/', $batchId) === 1) {
            $query->whereLike('BATCH_ID', $batchId . '%');
        }
        $dismissed = (string) ($filter['dismissed'] ?? '');
        if ($dismissed === 'Y') {
            $gone = Query::filter()
                ->logic('or')
                ->where('USER.ACTIVE', 'N')
                ->whereNull('USER.ID');
            if ($dismiss !== null) {
                $gone->where('USER.' . $dismiss, '<', new Date());
            }
            $query->where($gone);
        } elseif ($dismissed === 'N') {
            $query->where('USER.ACTIVE', 'Y');
            if ($dismiss !== null) {
                $query->where(
                    Query::filter()
                        ->logic('or')
                        ->whereNull('USER.' . $dismiss)
                        ->where('USER.' . $dismiss, '')
                        ->where('USER.' . $dismiss, '>=', new Date())
                );
            }
        }
        $from = $filter['awardedFrom'] ?? null;
        if ($from instanceof Date) {
            $query->where('AWARDED_AT', '>=', $from);
        }
        $to = $filter['awardedTo'] ?? null;
        if ($to instanceof Date) {
            $query->where('AWARDED_AT', '<=', $to);
        }

        return $query;
    }
}
