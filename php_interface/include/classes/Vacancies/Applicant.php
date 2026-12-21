<?php

namespace Belveb\Vacancies;

use Belveb\User\Avatar;
use Belveb\User\ColleagueVisibility;
use Belveb\User\MobPhones;
use Belveb\User\MobPhonesDisplay;
use Belveb\User\WorkPhones;
use Belveb\User\WorkPhonesDisplay;
use Bitrix\Main\UserTable;

final class Applicant
{
    /** @var list<string> */
    public const PHONE_FIELDS = ['WORK_PHONE', 'PERSONAL_MOBILE', 'PERSONAL_PHONE'];

    /**
     * @return array{SNAP_FULL_NAME: string, SNAP_PHONE: string, SNAP_EMAIL: string, SNAP_POSITION: string, SNAP_DEPARTMENT: string}
     */
    public static function snapshot(int $userId): array
    {
        $row = self::row($userId, [
            'ID',
            'LOGIN',
            'NAME',
            'LAST_NAME',
            'SECOND_NAME',
            'EMAIL',
            'WORK_PHONE',
            'PERSONAL_MOBILE',
            'PERSONAL_PHONE',
            'WORK_POSITION',
            'WORK_DEPARTMENT',
        ]);
        $name = self::fullName($row);
        if ($name === '') {
            $name = trim((string) ($row['LOGIN'] ?? ''));
        }

        return [
            'SNAP_FULL_NAME' => self::cut($name, 255),
            'SNAP_PHONE' => self::cut(self::phone($row), 64),
            'SNAP_EMAIL' => self::cut(trim((string) ($row['EMAIL'] ?? '')), 255),
            'SNAP_POSITION' => self::cut(trim((string) ($row['WORK_POSITION'] ?? '')), 255),
            'SNAP_DEPARTMENT' => self::cut(trim((string) ($row['WORK_DEPARTMENT'] ?? '')), 255),
        ];
    }

    /**
     * @param array<string, mixed> $userRow
     */
    public static function phone(array $userRow): string
    {
        foreach (self::PHONE_FIELDS as $field) {
            $value = trim((string) ($userRow[$field] ?? ''));
            if ($value !== '') {
                return $value;
            }
        }

        return '';
    }

    /**
     * @param array<string, mixed> $userRow
     */
    public static function fullName(array $userRow): string
    {
        $parts = array_filter([
            trim((string) ($userRow['LAST_NAME'] ?? '')),
            trim((string) ($userRow['NAME'] ?? '')),
            trim((string) ($userRow['SECOND_NAME'] ?? '')),
        ], static fn (string $part): bool => $part !== '');
        $name = trim(implode(' ', $parts));
        $collapsed = preg_replace('/\s+/u', ' ', $name);

        return is_string($collapsed) ? $collapsed : $name;
    }

    /**
     * @return array{name: string, phone: string, email: string, position: string, department: string, avatar: array<string, mixed>}|null
     */
    public static function contact(int $userId): ?array
    {
        $contacts = self::contactMany([$userId]);

        return $contacts[$userId] ?? null;
    }

    /**
     * @param list<int> $userIds
     * @return array<int, array{name: string, phone: string, email: string, position: string, department: string, avatar: array<string, mixed>}>
     */
    public static function contactMany(array $userIds): array
    {
        $ids = [];
        foreach ($userIds as $userId) {
            $id = (int) $userId;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }
        if ($ids === []) {
            return [];
        }

        $select = WorkPhonesDisplay::appendSelect(MobPhonesDisplay::appendSelect(array_values(array_unique(array_merge([
            'ID',
            'WORK_PHONE',
            'PERSONAL_MOBILE',
            'PERSONAL_PHONE',
            'WORK_POSITION',
            'WORK_DEPARTMENT',
        ], Avatar::select())))));
        $result = UserTable::getList([
            'filter' => ['@ID' => array_values($ids), '=ACTIVE' => 'Y'],
            'select' => $select,
        ]);
        $users = [];
        while ($row = $result->fetch()) {
            $users[] = $row;
        }
        $visibility = ColleagueVisibility::viewer();
        $visibility->preload(array_map(static fn (array $row): int => (int) ($row['ID'] ?? 0), $users));
        $workPhoneIds = [];
        foreach ($users as $row) {
            $userId = (int) ($row['ID'] ?? 0);
            if ($userId > 0 && $visibility->canSeeWorkPhone($userId)) {
                $workPhoneIds[] = $userId;
            }
        }
        $workPhonesByUser = WorkPhones::valuesForUsers($workPhoneIds);
        $mobVisibleIds = [];
        foreach ($users as $row) {
            $userId = (int) ($row['ID'] ?? 0);
            if ($userId > 0 && $visibility->canSeeMobile($userId)) {
                $mobVisibleIds[] = $userId;
            }
        }
        $mobPhonesByUser = MobPhones::valuesForUsers($mobVisibleIds);
        $views = Avatar::viewMany($users, 85, $visibility);
        $found = [];
        foreach ($users as $index => $row) {
            $userId = (int) ($row['ID'] ?? 0);
            $name = self::fullName($row);
            if ($name === '') {
                $name = trim((string) ($row['LOGIN'] ?? ''));
            }
            $phones = $visibility->phones(
                $userId,
                trim((string) ($row['WORK_PHONE'] ?? '')),
                trim((string) ($row['PERSONAL_MOBILE'] ?? '')),
                trim((string) ($row['PERSONAL_PHONE'] ?? ''))
            );
            $workExtras = $visibility->canSeeWorkPhone($userId)
                ? ($workPhonesByUser[$userId] ?? WorkPhones::list($row[WorkPhones::FIELD] ?? null))
                : [];
            $contactPhones = WorkPhonesDisplay::directoryContactLinks(
                $phones['work'],
                $workExtras,
                $phones['mobile'],
                $visibility->canSeeMobile($userId)
                    ? ($mobPhonesByUser[$userId] ?? MobPhones::list($row[MobPhones::FIELD] ?? null))
                    : null,
                $visibility->canSeeMobile($userId),
            );
            $found[$userId] = [
                'name' => $name,
                'phone' => $contactPhones[0]['text'] ?? '',
                'phones' => $contactPhones,
                'email' => trim((string) ($row['EMAIL'] ?? '')),
                'position' => trim((string) ($row['WORK_POSITION'] ?? '')),
                'department' => trim((string) ($row['WORK_DEPARTMENT'] ?? '')),
                'avatar' => self::avatarView($views[$index] ?? null),
            ];
        }

        return $found;
    }

    /**
     * @param array<string, mixed>|null $view
     * @return array{photo: string, initials: string, color: string, bg: string, text: string, alt: string}
     */
    private static function avatarView(?array $view): array
    {
        return [
            'photo' => (string) ($view['photo'] ?? ''),
            'initials' => (string) ($view['initials'] ?? ''),
            'color' => (string) ($view['color'] ?? ''),
            'bg' => (string) ($view['bg'] ?? ''),
            'text' => (string) ($view['text'] ?? ''),
            'alt' => (string) ($view['alt'] ?? ''),
        ];
    }

    /**
     * @param list<string> $select
     * @return array<string, mixed>
     */
    private static function row(int $userId, array $select): array
    {
        if ($userId < 1) {
            throw new VacanciesException('user_not_found');
        }
        $row = UserTable::getList([
            'filter' => ['=ID' => $userId],
            'select' => $select,
            'limit' => 1,
        ])->fetch();
        if (!is_array($row)) {
            throw new VacanciesException('user_not_found');
        }

        return $row;
    }

    private static function cut(string $value, int $length): string
    {
        if (mb_strlen($value) <= $length) {
            return $value;
        }

        return mb_substr($value, 0, $length);
    }
}
