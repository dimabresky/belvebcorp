<?php

namespace Belveb\User;

use Belveb\Birthday\Calendar;
use Bitrix\Main\Type\Date;

/**
 * Initials and a stable palette color for one user.
 * The stored value is a palette code. Pages never print a color that is not in PALETTE.
 */
final class Avatar
{
    public const PALETTE = [
        'emerald' => ['bg' => '#d1fae5', 'text' => '#047857'],
        'amber' => ['bg' => '#fef3c7', 'text' => '#b45309'],
        'rose' => ['bg' => '#ffe4e6', 'text' => '#be123c'],
        'sky' => ['bg' => '#e0f2fe', 'text' => '#0369a1'],
    ];

    /**
     * @var list<string>
     */
    public const SELECT = [
        'ID',
        'NAME',
        'LAST_NAME',
        'SECOND_NAME',
        'LOGIN',
        'EMAIL',
        'PERSONAL_PHOTO',
        'PERSONAL_BIRTHDAY',
        'UF_AVATAR_COLOR',
    ];

    private const WRITE_LIMIT = 50;

    /**
     * @return list<string>
     */
    public static function select(): array
    {
        if (self::storageReady()) {
            return self::SELECT;
        }

        return array_values(array_diff(self::SELECT, ['UF_AVATAR_COLOR']));
    }

    public static function initials(?string $lastName, ?string $name, ?string $login = null, ?string $email = null): string
    {
        $last = self::letter($lastName);
        $first = self::letter($name);
        if ($last !== '' && $first !== '') {
            return self::upper($last . $first);
        }
        if ($last !== '' || $first !== '') {
            return self::upper($last !== '' ? $last : $first);
        }
        $loginLetter = self::letter($login);
        if ($loginLetter !== '') {
            return self::upper($loginLetter);
        }

        return self::upper(self::letter($email));
    }

    /**
     * A known palette code is returned as stored. Anything else is the same crc32 code
     * whether or not this request manages to save it, so the circle does not change later.
     */
    public static function colorCode(int $userId, ?string $stored): string
    {
        $stored = trim((string) $stored);
        if (isset(self::PALETTE[$stored])) {
            return $stored;
        }

        $code = self::stableCode($userId > 0 ? $userId : $stored);
        if ($userId < 1 || !self::storageReady()) {
            return $code;
        }

        global $USER_FIELD_MANAGER;
        if (is_object($USER_FIELD_MANAGER)) {
            $USER_FIELD_MANAGER->Update('USER', $userId, ['UF_AVATAR_COLOR' => $code]);
        }

        return $code;
    }

    /**
     * Palette pair for a name that is not a user. Nothing is stored.
     *
     * @return array{bg: string, text: string}
     */
    public static function colorForName(string $name): array
    {
        $code = self::stableCode($name);

        return self::PALETTE[$code];
    }

    /**
     * @param array<string, mixed> $user
     * @return array{id: int, photo: string, initials: string, color: string, bg: string, text: string, alt: string, birthday: bool}
     */
    public static function view(array $user, int $size, ?ColleagueVisibility $visibility = null): array
    {
        $rows = self::viewMany([$user], $size, $visibility);

        return $rows[0] ?? self::pack(['ID' => 0], self::stableCode(0), $size, $visibility);
    }

    /**
     * @param list<array<string, mixed>> $users
     * @return list<array{id: int, photo: string, initials: string, color: string, bg: string, text: string, alt: string, birthday: bool}>
     */
    public static function viewMany(array $users, int $size, ?ColleagueVisibility $visibility = null): array
    {
        $visibility ??= ColleagueVisibility::viewer();
        $subjectIds = [];
        foreach ($users as $user) {
            if (!is_array($user)) {
                continue;
            }
            $id = (int) ($user['ID'] ?? 0);
            if ($id > 0) {
                $subjectIds[] = $id;
            }
        }
        $visibility->preload($subjectIds);
        $ready = self::storageReady();
        $today = new Date();
        $writes = 0;
        $views = [];
        foreach ($users as $user) {
            if (!is_array($user)) {
                continue;
            }
            $id = (int) ($user['ID'] ?? 0);
            $stored = $ready ? trim((string) ($user['UF_AVATAR_COLOR'] ?? '')) : '';
            if (isset(self::PALETTE[$stored])) {
                $code = $stored;
            } elseif ($id > 0 && $ready && $writes < self::WRITE_LIMIT) {
                $code = self::colorCode($id, $stored);
                $writes++;
            } else {
                $code = self::stableCode($id > 0 ? $id : (string) ($user['NAME'] ?? '') . (string) ($user['LAST_NAME'] ?? ''));
            }
            $views[] = self::pack($user, $code, $size, $visibility, $today);
        }

        return $views;
    }

    /**
     * Circle for a participant who has no user row. Nothing is stored.
     *
     * @return array{id: int, photo: string, initials: string, color: string, bg: string, text: string, alt: string, birthday: bool}
     */
    public static function unnamed(int $id, string $name, int $size, ?ColleagueVisibility $visibility = null): array
    {
        $parts = preg_split('/\s+/u', trim($name)) ?: [];

        return self::pack([
            'ID' => $id,
            'LAST_NAME' => (string) ($parts[0] ?? ''),
            'NAME' => (string) ($parts[1] ?? ''),
        ], self::stableCode($id > 0 ? $id : $name), $size, $visibility);
    }

    public static function storageReady(): bool
    {
        static $ready = null;
        if (is_bool($ready)) {
            return $ready;
        }
        if (!class_exists(\CUserTypeEntity::class)) {
            return false;
        }

        $found = false;
        $list = \CUserTypeEntity::GetList([], ['ENTITY_ID' => 'USER', 'FIELD_NAME' => 'UF_AVATAR_COLOR']);
        if (is_object($list) && is_array($list->Fetch())) {
            $found = true;
        }
        $ready = $found;

        return $ready;
    }

    /**
     * @param array<string, mixed> $user
     * @return array{id: int, photo: string, initials: string, color: string, bg: string, text: string, alt: string, birthday: bool}
     */
    private static function pack(
        array $user,
        string $code,
        int $size,
        ?ColleagueVisibility $visibility = null,
        ?Date $today = null
    ): array {
        $visibility ??= ColleagueVisibility::viewer();
        $pair = self::PALETTE[$code];
        $last = trim((string) ($user['LAST_NAME'] ?? ''));
        $name = trim((string) ($user['NAME'] ?? ''));
        $second = trim((string) ($user['SECOND_NAME'] ?? ''));
        $parts = array_filter([$last, $name, $second], static fn($v) => $v !== '');
        $alt = implode(' ', $parts);
        if ($alt === '') {
            $alt = trim((string) ($user['LOGIN'] ?? ''));
        }

        $personal = $user['PERSONAL_BIRTHDAY'] ?? null;
        $id = (int) ($user['ID'] ?? 0);
        $showPhoto = $visibility->canSeeAvatar($id);
        $photoSrc = $showPhoto ? self::photo((int) ($user['PERSONAL_PHOTO'] ?? 0), $size) : '';
        $birthday = $personal instanceof Date
            && $visibility->canSeeBirthday($id)
            && Calendar::isToday($personal, $today ?? new Date());

        return [
            'id' => $id,
            'photo' => $photoSrc,
            'initials' => self::initials($last, $name, (string) ($user['LOGIN'] ?? ''), (string) ($user['EMAIL'] ?? '')),
            'color' => $code,
            'bg' => $pair['bg'],
            'text' => $pair['text'],
            'alt' => $alt,
            'birthday' => $birthday,
        ];
    }

    private static function photo(int $id, int $size): string
    {
        if ($id < 1 || $size < 1) {
            return '';
        }

        $resized = \CFile::ResizeImageGet(
            $id,
            ['width' => $size * 2, 'height' => $size * 2],
            BX_RESIZE_IMAGE_EXACT
        );
        if (!is_array($resized)) {
            return '';
        }
        $src = (string) ($resized['src'] ?? '');
        if ($src === '' || str_contains($src, '..')) {
            return '';
        }

        return $src;
    }

    private static function letter(?string $value): string
    {
        $value = trim((string) $value);
        if ($value === '' || preg_match('/\p{L}/u', $value, $match) !== 1) {
            return '';
        }

        return (string) $match[0];
    }

    private static function upper(string $value): string
    {
        return $value === '' ? '' : mb_strtoupper($value);
    }

    private static function stableCode(int|string $seed): string
    {
        $codes = array_keys(self::PALETTE);
        $hash = crc32((string) $seed);
        if ($hash < 0) {
            $hash += 4294967296;
        }

        return $codes[$hash % count($codes)];
    }
}
