<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Main\UserTable;

class ProfileHeaderComponent extends CBitrixComponent
{
    /**
     * @var list<string>
     */
    private const FIELDS = [
        'ID',
        'NAME',
        'LAST_NAME',
        'SECOND_NAME',
        'EMAIL',
        'WORK_POSITION',
        'WORK_PHONE',
        'WORK_DEPARTMENT',
        'PERSONAL_PHOTO',
        'UF_TABEL_NUM',
        'UF_INNER_PHONE',
        'UF_ADDRESS',
        'UF_BOSS_ID',
        'UF_POS_INSTURCTION',
    ];

    public function executeComponent(): void
    {
        $this->arResult = $this->card();
        $this->includeComponentTemplate();
    }

    /**
     * @return array<string, mixed>
     */
    private function card(): array
    {
        $card = $this->blank();
        $userId = $this->userId();
        $row = $this->user($userId, false);
        if ($row === null) {
            return $card;
        }

        $card = $this->person($row);
        $bossId = $this->userIdValue($row['UF_BOSS_ID'] ?? 0);
        $boss = ($bossId > 0 && $bossId !== $userId) ? $this->user($bossId, true) : null;
        $card['MANAGER'] = $boss === null ? null : $this->manager($boss);

        return $card;
    }

    /**
     * @return array<string, mixed>
     */
    private function blank(): array
    {
        return [
            'NAME' => '',
            'POSITION' => '',
            'TABEL' => '',
            'PHOTO' => '',
            'EMAIL' => '',
            'PHONE' => '',
            'PHONE_HREF' => '',
            'INNER_PHONE' => '',
            'DEPARTMENT' => '',
            'ADDRESS' => '',
            'DUTIES_EMPTY' => true,
            'MANAGER' => null,
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function person(array $row): array
    {
        $phone = $this->text($row['WORK_PHONE'] ?? '');

        return [
            'NAME' => $this->fullName($row),
            'POSITION' => $this->text($row['WORK_POSITION'] ?? ''),
            'TABEL' => $this->text($row['UF_TABEL_NUM'] ?? ''),
            'PHOTO' => $this->photo($row['PERSONAL_PHOTO'] ?? 0),
            'EMAIL' => $this->text($row['EMAIL'] ?? ''),
            'PHONE' => $phone,
            'PHONE_HREF' => $this->phoneHref($phone),
            'INNER_PHONE' => $this->text($row['UF_INNER_PHONE'] ?? ''),
            'DEPARTMENT' => $this->text($row['WORK_DEPARTMENT'] ?? ''),
            'ADDRESS' => $this->text($row['UF_ADDRESS'] ?? ''),
            // shortcut: linked UF_POS_INSTURCTION is not rendered yet, show the document when its format is known
            'DUTIES_EMPTY' => !$this->linked($row['UF_POS_INSTURCTION'] ?? null),
            'MANAGER' => null,
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, string>
     */
    private function manager(array $row): array
    {
        $phone = $this->text($row['WORK_PHONE'] ?? '');

        return [
            'NAME' => $this->fullName($row),
            'POSITION' => $this->text($row['WORK_POSITION'] ?? ''),
            'PHOTO' => $this->photo($row['PERSONAL_PHOTO'] ?? 0),
            'EMAIL' => $this->text($row['EMAIL'] ?? ''),
            'PHONE' => $phone,
            'PHONE_HREF' => $this->phoneHref($phone),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function user(int $id, bool $activeOnly): ?array
    {
        if ($id < 1) {
            return null;
        }

        $filter = ['=ID' => $id];
        if ($activeOnly) {
            $filter['=ACTIVE'] = 'Y';
        }

        $row = UserTable::getList([
            'filter' => $filter,
            'select' => self::FIELDS,
            'limit' => 1,
        ])->fetch();

        return is_array($row) ? $row : null;
    }

    private function userId(): int
    {
        global $USER;

        if (!is_object($USER) || $USER->IsAuthorized() !== true) {
            return 0;
        }

        return (int) $USER->GetID();
    }

    /**
     * @param array<string, mixed> $row
     */
    private function fullName(array $row): string
    {
        $parts = [];
        foreach (['LAST_NAME', 'NAME', 'SECOND_NAME'] as $key) {
            $part = trim((string) ($row[$key] ?? ''));
            if ($part !== '') {
                $parts[] = $part;
            }
        }

        return implode(' ', $parts);
    }

    private function text(mixed $value): string
    {
        if (is_array($value)) {
            $value = reset($value);
        }

        return trim((string) $value);
    }

    private function userIdValue(mixed $value): int
    {
        return (int) $this->text($value);
    }

    private function linked(mixed $value): bool
    {
        if (is_array($value)) {
            foreach ($value as $item) {
                if ($this->linked($item)) {
                    return true;
                }
            }

            return false;
        }

        $text = trim((string) $value);

        return $text !== '' && $text !== '0';
    }

    private function photo(mixed $fileId): string
    {
        $id = (int) $fileId;
        if ($id < 1) {
            return '';
        }

        $resized = \CFile::ResizeImageGet(
            $id,
            ['width' => 260, 'height' => 260],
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

    private function phoneHref(string $phone): string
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
}
