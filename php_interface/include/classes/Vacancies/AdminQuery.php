<?php

namespace Belveb\Vacancies;

use Bitrix\Main\ORM\Query\Query;
use Bitrix\Main\Type\DateTime;

final class AdminQuery
{
    /** @var list<string> */
    private const SORT = ['ID', 'CREATED_AT', 'STATUS', 'SNAP_FULL_NAME', 'SNAP_VACANCY_NAME'];

    /**
     * @param array{id?: int, vacancyId?: int, status?: string, departmentId?: int, mail?: string, dateFrom?: string, dateTo?: string, q?: string} $filter
     * @param array<string, string> $order
     * @return array{rows: list<array<string, mixed>>, total: int}
     */
    public static function page(array $filter, array $order, int $offset, int $limit): array
    {
        $query = self::query($filter);
        $query->setOrder(self::order($order));
        $query->setOffset(max(0, $offset));
        $limit = max(1, min(200, $limit));
        $query->setLimit($limit);
        $query->countTotal(true);
        $result = $query->exec();

        return [
            'rows' => $result->fetchAll(),
            'total' => (int) $result->getCount(),
        ];
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<int>
     */
    public static function idsForAll(array $filter): array
    {
        $ids = [];
        $offset = 0;
        do {
            $chunk = self::page($filter, ['ID' => 'ASC'], $offset, 100);
            foreach ($chunk['rows'] as $row) {
                $id = (int) ($row['ID'] ?? 0);
                if ($id > 0) {
                    $ids[] = $id;
                }
            }
            $offset += 100;
            if (count($ids) > 1000) {
                break;
            }
        } while (count($chunk['rows']) === 100);

        return $ids;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function get(int $id): ?array
    {
        if ($id < 1) {
            return null;
        }
        $listed = self::page(['id' => $id], [], 0, 1);

        return $listed['rows'][0] ?? null;
    }

    /**
     * @param array<string, mixed> $filter
     */
    private static function query(array $filter): Query
    {
        $query = ApplicationTable::query()->setSelect(['*']);
        $scope = Access::scopeUserId();
        if ($scope !== null) {
            $query->where('RESPONSIBLE_ID', $scope);
        }
        $id = (int) ($filter['id'] ?? 0);
        if ($id > 0) {
            $query->where('ID', $id);
        }
        $vacancyId = (int) ($filter['vacancyId'] ?? 0);
        if ($vacancyId > 0) {
            $query->where('VACANCY_ID', $vacancyId);
        }
        $status = (string) ($filter['status'] ?? '');
        if (in_array($status, ApplicationTable::STATUSES, true)) {
            $query->where('STATUS', $status);
        }
        $mail = (string) ($filter['mail'] ?? '');
        if (in_array($mail, [
            ApplicationTable::MAIL_PENDING,
            ApplicationTable::MAIL_QUEUED,
            ApplicationTable::MAIL_FAILED,
            ApplicationTable::MAIL_SKIPPED,
        ], true)) {
            $query->where('MAIL_STATUS', $mail);
        }
        $departmentId = (int) ($filter['departmentId'] ?? 0);
        if ($departmentId > 0) {
            $ids = [];
            foreach (VacancyCatalog::adminRows() as $vacancy) {
                if ($vacancy['departmentId'] === $departmentId) {
                    $ids[] = $vacancy['id'];
                }
            }
            if ($ids === []) {
                $query->where('ID', 0);
            } else {
                $query->whereIn('VACANCY_ID', $ids);
            }
        }
        $from = self::bound((string) ($filter['dateFrom'] ?? ''), false);
        if ($from !== null) {
            $query->where('CREATED_AT', '>=', $from);
        }
        $to = self::bound((string) ($filter['dateTo'] ?? ''), true);
        if ($to !== null) {
            $query->where('CREATED_AT', '<=', $to);
        }
        $search = str_replace(['%', '_'], '', trim((string) ($filter['q'] ?? '')));
        if (mb_strlen($search) > 100) {
            $search = mb_substr($search, 0, 100);
        }
        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where(
                Query::filter()
                    ->logic('or')
                    ->whereLike('SNAP_FULL_NAME', $like)
                    ->whereLike('SNAP_EMAIL', $like)
                    ->whereLike('SNAP_PHONE', $like)
            );
        }

        return $query;
    }

    /**
     * @param array<string, string> $order
     * @return array<string, string>
     */
    private static function order(array $order): array
    {
        $sorted = [];
        foreach ($order as $field => $direction) {
            if (!in_array((string) $field, self::SORT, true)) {
                continue;
            }
            $sorted[(string) $field] = strtoupper((string) $direction) === 'ASC' ? 'ASC' : 'DESC';
        }
        if ($sorted === []) {
            return ApplicationTable::ORDER;
        }
        foreach (ApplicationTable::ORDER as $field => $direction) {
            if (!isset($sorted[$field])) {
                $sorted[$field] = $direction;
            }
        }

        return $sorted;
    }

    private static function bound(string $value, bool $end): ?DateTime
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }
        $day = null;
        foreach (['Y-m-d', 'd.m.Y', 'Y-m-d H:i:s', 'd.m.Y H:i:s'] as $format) {
            $parsed = \DateTime::createFromFormat($format, $value);
            $errors = \DateTime::getLastErrors();
            $clean = $errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0);
            if ($parsed instanceof \DateTime && $clean) {
                $day = $parsed->format('Y-m-d');
                break;
            }
        }
        if ($day === null) {
            return null;
        }
        $time = $end ? ' 23:59:59' : ' 00:00:00';

        return new DateTime($day . $time, 'Y-m-d H:i:s');
    }
}
