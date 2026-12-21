<?php

namespace Belveb\Welcome;

use Belveb\User\Avatar;
use Belveb\User\ColleagueVisibility;
use Belveb\User\MobPhones;
use Belveb\User\MobPhonesDisplay;
use Belveb\User\WorkPhones;
use Belveb\User\WorkPhonesDisplay;
use Bitrix\Main\Type\Date;

/**
 * One newcomer card. The board loads users and departments, this class only shapes them.
 */
final class Person
{
    /**
     * @param array<string, mixed> $user
     * @param array{id: int, name: string, tag: string}|null $department
     * @param array{id: int, name: string, href: string}|null $manager
     * @return array<string, mixed>
     */
    /**
     * @param list<string>|null $workExtrasPreload Batch-loaded UF_WORK_PHONE values for this user
     */
    public static function card(
        array $user,
        ?array $department,
        ?array $manager,
        Date $today,
        ?int $viewerId = null,
        ?array $workExtrasPreload = null,
    ): array {
        $last = trim((string) ($user['LAST_NAME'] ?? ''));
        $first = trim((string) ($user['NAME'] ?? ''));
        $second = trim((string) ($user['SECOND_NAME'] ?? ''));
        $start = Period::fromMixed($user['UF_START_DATE'] ?? null) ?? $today;
        $visibility = ($viewerId !== null && $viewerId > 0)
            ? ColleagueVisibility::viewer($viewerId)
            : ColleagueVisibility::viewer();
        $id = (int) ($user['ID'] ?? 0);
        $phones = $visibility->phones(
            $id,
            self::text($user['WORK_PHONE'] ?? ''),
            self::text($user['PERSONAL_MOBILE'] ?? ''),
            self::text($user['PERSONAL_PHONE'] ?? '')
        );
        $work = $phones['work'];
        $workExtrasRaw = $visibility->canSeeWorkPhone($id)
            ? ($workExtrasPreload ?? WorkPhones::list($user[WorkPhones::FIELD] ?? null))
            : [];
        $workLines = $visibility->canSeeWorkPhone($id)
            ? WorkPhonesDisplay::visibleLinks($work, $workExtrasRaw)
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
        if ($phone === '') {
            $phone = self::text($user['UF_INNER_PHONE'] ?? '');
        }

        return [
            'id' => $id,
            'name' => self::fullName($last, $first, $second),
            'href' => self::href($last, $first),
            'position' => self::text($user['WORK_POSITION'] ?? ''),
            'department' => $department['name'] ?? '',
            'departmentId' => (int) ($department['id'] ?? 0),
            'city' => $department['tag'] ?? '',
            'startDate' => $start->format('Y-m-d'),
            'startLabel' => Period::label($start, $today),
            'isFirstDay' => $start->format('Y-m-d') === $today->format('Y-m-d'),
            'duties' => self::nullable(self::cut(self::text($user['UF_DUTIES'] ?? ''), 500)),
            'phone' => self::nullable($phone),
            'workLines' => $workLines,
            'mobileLines' => $mobileLines,
            'email' => self::nullable(self::text($user['EMAIL'] ?? '')),
            'office' => self::nullable(self::text($user['UF_ADDRESS'] ?? '')),
            'manager' => $manager,
            'avatar' => Avatar::view($user, 96, $visibility),
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $catalog
     */
    public static function departmentId(mixed $value, array $catalog, int $preferred): int
    {
        $ids = self::ids($value);
        if ($preferred > 0 && in_array($preferred, $ids, true) && isset($catalog[$preferred])) {
            return $preferred;
        }
        foreach ($ids as $id) {
            if (isset($catalog[$id])) {
                return $id;
            }
        }

        return 0;
    }

    public static function href(string $last, string $first): string
    {
        $query = trim($last . ' ' . $first);
        if ($query === '') {
            return '';
        }

        return '/employers/?q=' . rawurlencode($query);
    }

    public static function fullName(string $last, string $first, string $second): string
    {
        $parts = array_values(array_filter([$last, $first, $second], static fn (string $part): bool => $part !== ''));

        return implode(' ', $parts);
    }

    public static function shortName(string $last, string $first, string $second): string
    {
        $initials = '';
        if ($first !== '') {
            $initials .= ' ' . mb_strtoupper(mb_substr($first, 0, 1)) . '.';
        }
        if ($second !== '') {
            $initials .= ' ' . mb_strtoupper(mb_substr($second, 0, 1)) . '.';
        }
        $text = trim($last . $initials);
        if ($text !== '') {
            return $text;
        }

        return self::fullName('', $first, $second);
    }

    /**
     * @param array<string, mixed> $user
     * @return array{id: int, name: string, href: string}|null
     */
    public static function manager(array $user): ?array
    {
        $id = (int) ($user['ID'] ?? 0);
        $last = trim((string) ($user['LAST_NAME'] ?? ''));
        $first = trim((string) ($user['NAME'] ?? ''));
        $second = trim((string) ($user['SECOND_NAME'] ?? ''));
        $name = self::shortName($last, $first, $second);
        if ($id < 1 || $name === '') {
            return null;
        }

        return [
            'id' => $id,
            'name' => $name,
            'href' => self::href($last, $first),
        ];
    }

    /**
     * @return list<int>
     */
    private static function ids(mixed $value): array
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

    private static function text(mixed $value): string
    {
        if (is_array($value)) {
            $value = reset($value);
        }
        if (!is_scalar($value)) {
            return '';
        }

        return trim((string) $value);
    }

    private static function cut(string $value, int $limit): string
    {
        if (mb_strlen($value) <= $limit) {
            return $value;
        }

        return mb_substr($value, 0, $limit);
    }

    private static function nullable(string $value): ?string
    {
        return $value === '' ? null : $value;
    }
}
