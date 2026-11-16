<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\User\Avatar;
use Bitrix\Main\Type\Date;
use Bitrix\Main\UserTable;
use Bitrix\Main\UserUtils;

class EmployersDirectoryComponent extends CBitrixComponent
{
    private const LIMIT = 50;

    /**
     * @var list<string>
     */
    private const FIELDS = [
        'ID',
        'NAME',
        'LAST_NAME',
        'SECOND_NAME',
        'EMAIL',
        'WORK_PHONE',
        'PERSONAL_PHONE',
        'PERSONAL_MOBILE',
        'WORK_POSITION',
        'WORK_DEPARTMENT',
        'PERSONAL_PHOTO',
        'PERSONAL_BIRTHDAY',
        'UF_INNER_PHONE',
        'UF_ADDRESS',
    ];

    public function executeComponent(): void
    {
        global $USER;

        if (!is_object($USER) || $USER->IsAuthorized() !== true) {
            return;
        }

        $query = $this->query();
        $order = (string) ($this->request['order'] ?? '') === 'desc' ? 'desc' : 'asc';
        $direction = $order === 'desc' ? 'DESC' : 'ASC';
        $filter = $this->filter($query);
        $listQuery = [
            'filter' => $filter ?? [],
            'select' => array_values(array_unique(array_merge(self::FIELDS, Avatar::select()))),
            'order' => [
                'LAST_NAME' => $direction,
                'NAME' => $direction,
                'SECOND_NAME' => $direction,
                'ID' => 'ASC',
            ],
            'data_doubling' => false,
        ];
        if ($query === '') {
            $listQuery['limit'] = self::LIMIT;
        }

        $users = [];
        if ($filter !== null) {
            $list = UserTable::getList($listQuery);
            while ($user = $list->fetch()) {
                if (is_array($user)) {
                    $users[] = $user;
                }
            }
        }
        $rows = $this->rows($users);

        $this->arResult = [
            'QUERY' => $query,
            'ORDER' => $order,
            'ROWS' => $rows,
            'SORT_URL' => $this->url($query, $order === 'desc' ? 'asc' : 'desc'),
            'RESET_URL' => '/employers/',
        ];
        $this->includeComponentTemplate();
    }

    private function query(): string
    {
        $query = trim((string) ($this->request['q'] ?? ''));
        if (mb_strlen($query) < 3) {
            return '';
        }
        if (mb_strlen($query) > 100) {
            $query = mb_substr($query, 0, 100);
        }

        return $query;
    }

    /**
     * @return array<int|string, mixed>|null
     */
    private function filter(string $query): ?array
    {
        $filter = [
            '=ACTIVE' => 'Y',
            '@GROUPS.GROUP.STRING_ID' => ['employer', 'boss'],
            [
                'LOGIC' => 'OR',
                '!=NAME' => '',
                '!=LAST_NAME' => '',
            ],
        ];
        if ($query === '') {
            return $filter;
        }

        $search = UserUtils::getAdminSearchFilter(['FIND' => $query]);
        if ($search === []) {
            return null;
        }
        $filter[] = $search;

        return $filter;
    }

    private function url(string $query, string $order): string
    {
        $params = [];
        if ($query !== '') {
            $params['q'] = $query;
        }
        if ($order === 'desc') {
            $params['order'] = 'desc';
        }
        if ($params === []) {
            return '/employers/';
        }

        return '/employers/?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * @param list<array<string, mixed>> $users
     * @return list<array<string, mixed>>
     */
    private function rows(array $users): array
    {
        $views = [];
        foreach (Avatar::viewMany($users, 50) as $view) {
            $views[$view['id']] = $view;
        }

        $rows = [];
        foreach ($users as $user) {
            $id = (int) ($user['ID'] ?? 0);
            $rows[] = $this->row($user, $views[$id] ?? Avatar::unnamed($id, $this->fullName($user), 50));
        }

        return $rows;
    }

    /**
     * @param array<string, mixed> $user
     * @param array<string, mixed> $avatar
     * @return array<string, mixed>
     */
    private function row(array $user, array $avatar): array
    {
        return [
            'id' => (int) ($user['ID'] ?? 0),
            'name' => $this->fullName($user),
            'position' => $this->text($user['WORK_POSITION'] ?? ''),
            'department' => $this->text($user['WORK_DEPARTMENT'] ?? ''),
            'avatar' => $avatar,
            'email' => $this->text($user['EMAIL'] ?? ''),
            'emailHref' => $this->mailHref($this->text($user['EMAIL'] ?? '')),
            'phones' => $this->phones($user),
            'inner' => $this->text($user['UF_INNER_PHONE'] ?? ''),
            'address' => $this->text($user['UF_ADDRESS'] ?? ''),
            'birthday' => $this->birthday($user['PERSONAL_BIRTHDAY'] ?? null),
        ];
    }

    /**
     * @param array<string, mixed> $user
     * @return list<array{text: string, href: string}>
     */
    private function phones(array $user): array
    {
        $work = $this->text($user['WORK_PHONE'] ?? '');
        $mobile = $this->text($user['PERSONAL_MOBILE'] ?? '');
        if ($mobile === '') {
            $mobile = $this->text($user['PERSONAL_PHONE'] ?? '');
        }
        if ($mobile === $work) {
            $mobile = '';
        }
        $phones = [];
        foreach ([$work, $mobile] as $phone) {
            if ($phone === '') {
                continue;
            }
            $phones[] = [
                'text' => $phone,
                'href' => $this->phoneHref($phone),
            ];
        }

        return $phones;
    }

    /**
     * @param array<string, mixed> $user
     */
    private function fullName(array $user): string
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

    private function text(mixed $value): string
    {
        if (is_array($value)) {
            $value = reset($value);
        }

        return trim((string) $value);
    }

    private function birthday(mixed $value): string
    {
        if (!$value instanceof Date) {
            return '';
        }
        if ($value->getTimestamp() <= 0) {
            return '';
        }

        return $value->format('d.m');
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

    private function mailHref(string $email): string
    {
        if (preg_match('/^[^\s<>"\']+@[^\s<>"\']+$/', $email) !== 1) {
            return '';
        }

        return 'mailto:' . $email;
    }
}
