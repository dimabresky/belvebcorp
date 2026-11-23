<?php

namespace Belveb\Welcome;

use Belveb\Absence\Person as AbsencePerson;
use Belveb\Awards\Employee;
use Belveb\People\Employees;
use Bitrix\Highloadblock\HighloadBlockTable;
use Bitrix\Main\DB\SqlQueryException;
use Bitrix\Main\Event;
use Bitrix\Main\Loader;
use Bitrix\Main\Type\Date;
use Bitrix\Main\Type\DateTime;
use Bitrix\Main\UserTable;

/**
 * One greeting from one author to one newcomer on one start date.
 *
 * After a successful insert the service sends OnBelvebEmployeeWelcomed
 * (empty module id) with ID, FROM_ID, TO_ID, START_DATE (Date) and MESSAGE.
 * A listener that throws does not roll the row back.
 */
final class WelcomeService
{
    public const EVENT = 'OnBelvebEmployeeWelcomed';

    public const MAX_LENGTH = 2500;

    /**
     * @return array{ok: true, id: int}
     */
    public static function send(int $fromId, int $toId, string $message): array
    {
        if (!self::storageReady()) {
            throw new WelcomeException('storage');
        }
        if ($fromId < 1 || !self::active($fromId)) {
            throw new WelcomeException('auth');
        }
        if ($fromId === $toId) {
            throw new WelcomeException('self');
        }

        $message = self::plain($message);
        $length = mb_strlen($message);
        if ($length < 1) {
            throw new WelcomeException('empty');
        }
        if ($length > self::MAX_LENGTH) {
            throw new WelcomeException('too_long');
        }

        $start = self::startDate($toId);
        if ($start === null) {
            throw new WelcomeException('not_new');
        }
        if (self::has($fromId, $toId, $start->format('Y-m-d'))) {
            throw new WelcomeException('already');
        }

        try {
            $result = WelcomeTable::add([
                'UF_FROM' => $fromId,
                'UF_TO' => $toId,
                'UF_START_DATE' => $start,
                'UF_MESSAGE' => $message,
                'UF_CREATED' => new DateTime(),
            ]);
        } catch (SqlQueryException $exception) {
            if (self::duplicate($exception->getMessage())) {
                throw new WelcomeException('already');
            }
            throw $exception;
        }
        if (!$result->isSuccess()) {
            $errors = implode('; ', $result->getErrorMessages());
            if (self::duplicate($errors)) {
                throw new WelcomeException('already');
            }
            throw new \RuntimeException($errors);
        }

        $id = (int) $result->getId();
        Board::forget();
        self::notify($id, $fromId, $toId, $start, $message);

        return ['ok' => true, 'id' => $id];
    }

    public static function has(int $fromId, int $toId, string $startDate): bool
    {
        $set = self::idsGreetedBy($fromId, [$toId], [$startDate]);

        return isset($set[$toId . '|' . $startDate]);
    }

    /**
     * @param list<int> $toIds
     * @param list<string> $startDates
     * @return array<string, true>
     */
    public static function idsGreetedBy(int $fromId, array $toIds, array $startDates): array
    {
        $toIds = array_values(array_unique(array_filter(array_map('intval', $toIds), static fn (int $id): bool => $id > 0)));
        $dates = [];
        foreach ($startDates as $startDate) {
            $date = Period::fromMixed($startDate);
            if ($date !== null) {
                $dates[$date->format('Y-m-d')] = $date;
            }
        }
        if ($fromId < 1 || $toIds === [] || $dates === [] || !self::storageReady()) {
            return [];
        }

        $set = [];
        // shortcut: CSQLWhere date IN calls compile() on the value array, filter dates in PHP until that case accepts an array
        $rows = WelcomeTable::getList([
            'filter' => [
                '=UF_FROM' => $fromId,
                '@UF_TO' => $toIds,
            ],
            'select' => ['UF_TO', 'UF_START_DATE'],
        ]);
        while ($row = $rows->fetch()) {
            $date = Period::fromMixed($row['UF_START_DATE'] ?? null);
            if ($date === null || !isset($dates[$date->format('Y-m-d')])) {
                continue;
            }
            $set[(int) ($row['UF_TO'] ?? 0) . '|' . $date->format('Y-m-d')] = true;
        }

        return $set;
    }

    public static function storageReady(): bool
    {
        static $ready = null;
        if (is_bool($ready)) {
            return $ready;
        }
        if (!Loader::includeModule('highloadblock')) {
            $ready = false;

            return false;
        }

        $found = HighloadBlockTable::getList([
            'filter' => ['=TABLE_NAME' => WelcomeTable::getTableName()],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();
        $ready = is_array($found);

        return $ready;
    }

    private static function startDate(int $toId): ?Date
    {
        if ($toId < 1 || !UserTable::getEntity()->hasField('UF_START_DATE')) {
            return null;
        }

        $select = ['ID', 'UF_START_DATE'];
        $dismiss = Employee::dismissField();
        if ($dismiss !== null && UserTable::getEntity()->hasField($dismiss)) {
            $select[] = $dismiss;
        }
        $row = UserTable::getList([
            'filter' => array_merge(Employees::baseFilter(), ['=ID' => $toId]),
            'select' => $select,
            'limit' => 1,
            'data_doubling' => false,
        ])->fetch();
        if (!is_array($row) || AbsencePerson::left($row)) {
            return null;
        }
        $start = Period::fromMixed($row['UF_START_DATE'] ?? null);
        if ($start === null) {
            return null;
        }
        $window = Period::window(Period::today(), 'week');
        if (!Period::contains($start, $window['from'], $window['to'])) {
            return null;
        }

        return $start;
    }

    private static function active(int $userId): bool
    {
        $row = UserTable::getList([
            'filter' => ['=ID' => $userId, '=ACTIVE' => 'Y'],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();

        return is_array($row);
    }

    private static function plain(string $message): string
    {
        $text = strip_tags($message);
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = preg_replace("/\n{3,}/", "\n\n", $text);
        if (!is_string($text)) {
            $text = '';
        }

        return trim($text);
    }

    private static function notify(int $id, int $fromId, int $toId, Date $start, string $message): void
    {
        try {
            (new Event('', self::EVENT, [
                'ID' => $id,
                'FROM_ID' => $fromId,
                'TO_ID' => $toId,
                'START_DATE' => $start,
                'MESSAGE' => $message,
            ]))->send();
        } catch (\Throwable $exception) {
            AddMessage2Log($exception->getMessage(), 'belveb.welcome');
        }
    }

    private static function duplicate(string $message): bool
    {
        return str_contains($message, 'ux_belveb_welcome')
            || str_contains($message, '1062')
            || str_contains($message, 'Duplicate');
    }
}
