<?php

namespace Belveb\Departments;

use Belveb\People\Employees as People;
use Belveb\User\Avatar;
use Belveb\User\ColleagueVisibility;
use Belveb\User\MobPhones;
use Belveb\User\MobPhonesDisplay;
use Belveb\User\WorkPhones;
use Belveb\User\WorkPhonesDisplay;
use Belveb\User\ProfilePage;
use Bitrix\Main\Application;
use Bitrix\Main\Data\Cache;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\UserTable;

/**
 * Staff of one department. Heads come from the HEAD property, then the name order.
 */
final class Employees
{
    private const CACHE_TTL = 3600;

    private const CACHE_DIR = '/belveb/departments/employees';

    private const DIRECTORY = '/employers/';

    /** @var array<string, mixed>|null */
    private static ?array $memory = null;

    public static function forget(): void
    {
        self::$memory = null;
        Cache::createInstance()->cleanDir(self::CACHE_DIR);
    }

    public static function onUserChanged(mixed ...$payload): void
    {
        self::forget();

        $fields = $payload[0] ?? null;
        if (!is_array($fields)) {
            return;
        }

        $userId = (int) ($fields['ID'] ?? $fields['USER_ID'] ?? 0);
        if ($userId > 0) {
            Groups::syncUser($userId);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function byDepartment(int $elementId): array
    {
        if ($elementId < 1) {
            return [];
        }

        return self::presentList(self::roster()['by'][$elementId] ?? []);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function heads(int $elementId): array
    {
        if ($elementId < 1) {
            return [];
        }

        return self::presentList(self::roster()['heads'][$elementId] ?? []);
    }

    public static function count(int $elementId): int
    {
        return count(self::byDepartment($elementId));
    }

    public static function label(int $elementId): string
    {
        $label = self::roster()['labels'][$elementId] ?? '';
        if (is_string($label) && $label !== '') {
            return $label;
        }
        Loc::loadMessages(__DIR__ . '/Catalog.php');
        $empty = Loc::getMessage('BELVEB_DEPARTMENTS_HEAD_EMPTY');

        return is_string($empty) ? $empty : '';
    }

    /**
     * @return array{filled: int, invalid: int}
     */
    public static function stats(): array
    {
        $roster = self::roster();

        return [
            'filled' => (int) $roster['filled'],
            'invalid' => (int) $roster['invalid'],
        ];
    }

    /**
     * @return array{
     *     by: array<int, list<array<string, mixed>>>,
     *     heads: array<int, list<array<string, mixed>>>,
     *     labels: array<int, string>,
     *     filled: int,
     *     invalid: int
     * }
     */
    private static function roster(): array
    {
        if (self::$memory !== null) {
            return self::$memory;
        }

        $iblockId = Catalog::iblockId();
        $empty = ['by' => [], 'heads' => [], 'labels' => [], 'filled' => 0, 'invalid' => 0];
        if ($iblockId === null) {
            self::$memory = $empty;

            return self::$memory;
        }

        $cache = Cache::createInstance();
        $key = (string) $iblockId;
        if ($cache->initCache(self::CACHE_TTL, $key, self::CACHE_DIR)) {
            $cached = $cache->getVars();
            self::$memory = is_array($cached) ? $cached : $empty;

            return self::$memory;
        }
        if (!$cache->startDataCache()) {
            self::$memory = self::load();

            return self::$memory;
        }

        $tags = Application::getInstance()->getTaggedCache();
        $tags->startTagCache(self::CACHE_DIR);
        try {
            $loaded = self::load();
        } catch (\Throwable $exception) {
            $tags->abortTagCache();
            $cache->abortDataCache();
            throw $exception;
        }
        $tags->registerTag('iblock_id_' . $iblockId);
        $tags->endTagCache();
        $cache->endDataCache($loaded);
        self::$memory = $loaded;

        return self::$memory;
    }

    /**
     * @return array{
     *     by: array<int, list<array<string, mixed>>>,
     *     heads: array<int, list<array<string, mixed>>>,
     *     labels: array<int, string>,
     *     filled: int,
     *     invalid: int
     * }
     */
    private static function load(): array
    {
        $active = [];
        foreach (Catalog::plain() as $row) {
            $active[$row['id']] = $row['name'];
        }

        $users = [];
        $list = UserTable::getList([
            'filter' => People::baseFilter(),
            'select' => WorkPhonesDisplay::appendSelect(MobPhonesDisplay::appendSelect(array_values(array_unique(array_merge(Avatar::select(), [
                'WORK_PHONE',
                'PERSONAL_PHONE',
                'PERSONAL_MOBILE',
                'WORK_POSITION',
                'UF_DEPARTMENT',
            ]))))),
            'order' => [
                'LAST_NAME' => 'ASC',
                'NAME' => 'ASC',
                'SECOND_NAME' => 'ASC',
                'ID' => 'ASC',
            ],
            'data_doubling' => false,
        ]);
        while ($user = $list->fetch()) {
            if (is_array($user)) {
                $users[(int) $user['ID']] = $user;
            }
        }

        $members = [];
        $filled = 0;
        $invalid = 0;
        foreach ($users as $user) {
            $ids = self::departmentIds($user['UF_DEPARTMENT'] ?? null);
            if ($ids === []) {
                continue;
            }
            $filled++;
            foreach ($ids as $departmentId) {
                if (!isset($active[$departmentId])) {
                    $invalid++;
                    continue;
                }
                $members[$departmentId][] = $user;
            }
        }

        $by = [];
        $heads = [];
        $labels = [];
        foreach (Catalog::visible() as $element) {
            $id = $element['id'];
            $name = $element['name'];
            $headIds = $element['headIds'];
            $headCards = [];
            foreach ($headIds as $userId) {
                if (!isset($users[$userId])) {
                    continue;
                }
                $headCards[] = ['user' => $users[$userId], 'department' => $name];
                if (!isset($labels[$id])) {
                    $labels[$id] = self::short($users[$userId]);
                }
            }
            $heads[$id] = $headCards;

            $order = array_flip($headIds);
            $first = [];
            $rest = [];
            foreach ($members[$id] ?? [] as $user) {
                $userId = (int) $user['ID'];
                $item = ['user' => $user, 'department' => $name];
                if (isset($order[$userId])) {
                    $first[$order[$userId]] = $item;
                } else {
                    $rest[] = $item;
                }
            }
            ksort($first);
            $by[$id] = array_merge(array_values($first), $rest);
        }

        return [
            'by' => $by,
            'heads' => $heads,
            'labels' => $labels,
            'filled' => $filled,
            'invalid' => $invalid,
        ];
    }

    /**
     * @return list<int>
     */
    private static function departmentIds(mixed $value): array
    {
        if (is_array($value)) {
            $ids = [];
            foreach ($value as $item) {
                if (is_array($item)) {
                    $item = $item['VALUE'] ?? $item['ID'] ?? 0;
                }
                if (!is_scalar($item)) {
                    continue;
                }
                $id = (int) $item;
                if ($id > 0) {
                    $ids[] = $id;
                }
            }

            return $ids;
        }
        if (!is_scalar($value)) {
            return [];
        }
        $id = (int) $value;

        return $id > 0 ? [$id] : [];
    }

    /**
     * @param list<array{user: array<string, mixed>, department: string}> $items
     * @return list<array<string, mixed>>
     */
    private static function presentList(array $items): array
    {
        if ($items === []) {
            return [];
        }
        $visibility = ColleagueVisibility::viewer();
        $users = [];
        foreach ($items as $item) {
            if (!is_array($item['user'] ?? null)) {
                continue;
            }
            $users[] = $item['user'];
        }
        $visibility->preload(array_map(static fn (array $user): int => (int) ($user['ID'] ?? 0), $users));
        $workPhoneIds = [];
        foreach ($users as $user) {
            $id = (int) ($user['ID'] ?? 0);
            if ($id > 0 && $visibility->canSeeWorkPhone($id)) {
                $workPhoneIds[] = $id;
            }
        }
        $workPhonesByUser = WorkPhones::valuesForUsers($workPhoneIds);
        $cards = [];
        foreach ($items as $item) {
            if (!is_array($item['user'] ?? null)) {
                continue;
            }
            $cards[] = self::card(
                $item['user'],
                (string) ($item['department'] ?? ''),
                $visibility,
                $workPhonesByUser,
            );
        }

        return $cards;
    }

    /**
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    private static function card(
        array $user,
        string $department,
        ColleagueVisibility $visibility,
        array $workPhonesByUser = [],
    ): array {
        $id = (int) ($user['ID'] ?? 0);
        $name = self::fullName($user);
        $phones = $visibility->phones(
            $id,
            self::scalar($user['WORK_PHONE'] ?? ''),
            self::scalar($user['PERSONAL_MOBILE'] ?? ''),
            self::scalar($user['PERSONAL_PHONE'] ?? '')
        );
        $work = $phones['work'];
        $workExtras = $visibility->canSeeWorkPhone($id)
            ? ($workPhonesByUser[$id] ?? WorkPhones::list($user[WorkPhones::FIELD] ?? null))
            : [];
        $workLines = $visibility->canSeeWorkPhone($id)
            ? WorkPhonesDisplay::visibleLinks($work, $workExtras)
            : [];
        $mobileAllowed = $visibility->canSeeMobile($id);
        $mobileLines = $workLines === []
            ? MobPhonesDisplay::visibleLinks(
                $phones['mobile'],
                $user[MobPhones::FIELD] ?? null,
                $mobileAllowed,
            )
            : [];
        $phone = $workLines[0]['text'] ?? ($mobileLines[0]['text'] ?? '');
        $email = trim((string) ($user['EMAIL'] ?? ''));

        return [
            'id' => $id,
            'name' => $name,
            'position' => trim((string) ($user['WORK_POSITION'] ?? '')),
            'department' => $department,
            'phone' => $phone,
            'tel' => self::tel($phone),
            'workLines' => $workLines,
            'mobileLines' => $mobileLines,
            'email' => $email,
            'mailto' => self::mailto($email),
            'avatar' => Avatar::view($user, 96, $visibility),
            'directoryUrl' => self::DIRECTORY,
            'profileUrl' => ProfilePage::url($id),
        ];
    }

    private static function scalar(mixed $value): string
    {
        if (is_array($value)) {
            $value = reset($value);
        }

        return trim((string) $value);
    }

    /**
     * @param array<string, mixed> $user
     */
    private static function fullName(array $user): string
    {
        $parts = [];
        foreach (['LAST_NAME', 'NAME', 'SECOND_NAME'] as $key) {
            $part = trim((string) ($user[$key] ?? ''));
            if ($part !== '') {
                $parts[] = $part;
            }
        }

        return implode(' ', $parts);
    }

    /**
     * @param array<string, mixed> $user
     */
    private static function short(array $user): string
    {
        $last = trim((string) ($user['LAST_NAME'] ?? ''));
        $name = trim((string) ($user['NAME'] ?? ''));
        $second = trim((string) ($user['SECOND_NAME'] ?? ''));
        $initials = '';
        if ($name !== '') {
            $initials .= ' ' . mb_strtoupper(mb_substr($name, 0, 1)) . '.';
        }
        if ($second !== '') {
            $initials .= ' ' . mb_strtoupper(mb_substr($second, 0, 1)) . '.';
        }
        $text = trim($last . $initials);
        if ($text !== '') {
            return $text;
        }

        return trim($name . ($second !== '' ? ' ' . $second : ''));
    }

    private static function tel(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if ($digits === '') {
            return '';
        }
        if (str_contains($phone, '+') || str_starts_with($digits, '375')) {
            return 'tel:+' . $digits;
        }

        return 'tel:' . $digits;
    }

    private static function mailto(string $email): string
    {
        if (preg_match('/^[^\s<>"\']+@[^\s<>"\']+$/', $email) !== 1) {
            return '';
        }

        return 'mailto:' . $email;
    }
}
