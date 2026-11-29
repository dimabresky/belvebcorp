<?php

namespace Belveb\Birthday;

use Bitrix\Highloadblock\HighloadBlockTable;
use Bitrix\Main\DB\SqlQueryException;
use Bitrix\Main\Event;
use Bitrix\Main\Loader;
use Bitrix\Main\Type\Date;
use Bitrix\Main\Type\DateTime;
use Belveb\People\Employees;
use Belveb\User\ColleagueVisibility;
use Bitrix\Main\UserTable;

/**
 * One congratulation from one author to one person on one celebration day.
 *
 * After a successful insert the service sends OnBelvebBirthdayCongratulated
 * (empty module id) with ID, FROM_USER_ID, TO_USER_ID, CELEBRATED (Date),
 * MESSAGE (plain text, or an empty string when the greeting is only a sticker),
 * STICKER, STICKER_SRC and PRESET.
 * A listener that throws does not roll the row back and does not change the result.
 * Only a future notification mechanism may change UF_NOTIFY_STATUS and UF_NOTIFIED_AT.
 * That listener also builds the default notification line. This class does not.
 */
final class Congratulations
{
    public const EVENT = 'OnBelvebBirthdayCongratulated';

    /**
     * @return array{id: int, celebrated: string}
     */
    public static function congratulate(int $fromId, int $toId, string $message, string $sticker, string $preset = ''): array
    {
        if (!self::storageReady()) {
            throw new CongratException('storage');
        }
        if ($fromId === $toId) {
            throw new CongratException('self');
        }
        if (!ColleagueVisibility::viewer($fromId)->canSeeBirthday($toId)) {
            throw new CongratException('recipient');
        }

        $birthday = self::recipientBirthday($toId);
        $today = new Date();
        $occurrence = Calendar::occurrence($birthday, (int) $today->format('Y'));
        if ($occurrence === null || Calendar::state($occurrence, $today, false, false) !== 'open') {
            throw new CongratException('window');
        }

        $message = self::plain($message);
        if (mb_strlen($message) > 2500) {
            throw new CongratException('message');
        }
        if ($sticker !== '' && !isset(Stickers::LIST[$sticker])) {
            throw new CongratException('sticker');
        }
        if ($message === '' && $sticker === '') {
            throw new CongratException('message');
        }
        if ($preset !== '' && !in_array($preset, Presets::LIST, true)) {
            throw new CongratException('preset');
        }
        if (self::exists($fromId, $toId, $occurrence)) {
            throw new CongratException('already');
        }

        try {
            $result = CongratTable::add([
                'UF_FROM_USER' => $fromId,
                'UF_TO_USER' => $toId,
                'UF_CELEBRATED' => $occurrence,
                'UF_MESSAGE' => $message,
                'UF_STICKER' => $sticker,
                'UF_PRESET' => $preset,
                'UF_CREATED' => new DateTime(),
                'UF_NOTIFY_STATUS' => 'pending',
            ]);
        } catch (SqlQueryException $exception) {
            if (self::duplicate($exception)) {
                throw new CongratException('already');
            }
            throw $exception;
        }
        if (!$result->isSuccess()) {
            $errors = implode('; ', $result->getErrorMessages());
            if (self::duplicateMessage($errors)) {
                throw new CongratException('already');
            }
            throw new \RuntimeException($errors);
        }

        $id = (int) $result->getId();
        self::notify($id, $fromId, $toId, $occurrence, $message, $sticker, $preset);

        return ['id' => $id, 'celebrated' => $occurrence->format('Y-m-d')];
    }

    /**
     * @return array<string, true>
     */
    public static function doneFor(int $fromId, Date $from, Date $to): array
    {
        if ($fromId < 1 || !self::storageReady()) {
            return [];
        }

        $set = [];
        $rows = CongratTable::getList([
            'filter' => [
                '=UF_FROM_USER' => $fromId,
                '>=UF_CELEBRATED' => $from,
                '<=UF_CELEBRATED' => $to,
            ],
            'select' => ['UF_TO_USER', 'UF_CELEBRATED'],
        ]);
        while ($row = $rows->fetch()) {
            $date = $row['UF_CELEBRATED'] ?? null;
            if (!$date instanceof Date) {
                continue;
            }
            $set[(int) ($row['UF_TO_USER'] ?? 0) . '|' . $date->format('Y-m-d')] = true;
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
            'filter' => ['=TABLE_NAME' => CongratTable::getTableName()],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();
        $ready = is_array($found);

        return $ready;
    }

    private static function recipientBirthday(int $toId): Date
    {
        if ($toId < 1) {
            throw new CongratException('recipient');
        }

        $filter = Employees::baseFilter();
        $filter['=ID'] = $toId;
        $row = UserTable::getList([
            'filter' => $filter,
            'select' => ['ID', 'PERSONAL_BIRTHDAY'],
            'limit' => 1,
            'data_doubling' => false,
        ])->fetch();
        $birthday = is_array($row) ? ($row['PERSONAL_BIRTHDAY'] ?? null) : null;
        if (!$birthday instanceof Date) {
            throw new CongratException('recipient');
        }

        return $birthday;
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

    private static function exists(int $fromId, int $toId, Date $occurrence): bool
    {
        $row = CongratTable::getList([
            'filter' => [
                '=UF_FROM_USER' => $fromId,
                '=UF_TO_USER' => $toId,
                '=UF_CELEBRATED' => $occurrence,
            ],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();

        return is_array($row);
    }

    private static function notify(int $id, int $fromId, int $toId, Date $celebrated, string $message, string $sticker, string $preset): void
    {
        try {
            (new Event('', self::EVENT, [
                'ID' => $id,
                'FROM_USER_ID' => $fromId,
                'TO_USER_ID' => $toId,
                'CELEBRATED' => $celebrated,
                'MESSAGE' => $message,
                'STICKER' => $sticker,
                'STICKER_SRC' => Stickers::src($sticker),
                'PRESET' => $preset,
            ]))->send();
        } catch (\Throwable $exception) {
            AddMessage2Log($exception->getMessage(), 'belveb.birthday');
        }
    }

    private static function duplicate(SqlQueryException $exception): bool
    {
        return self::duplicateMessage($exception->getMessage());
    }

    private static function duplicateMessage(string $message): bool
    {
        return str_contains($message, 'ux_belveb_bday_congrat')
            || str_contains($message, '1062')
            || str_contains($message, 'Duplicate');
    }
}
