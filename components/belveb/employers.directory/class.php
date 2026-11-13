<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Main\ORM\Fields\ExpressionField;
use Bitrix\Main\Type\Date;
use Bitrix\Main\UserTable;

class EmployersDirectoryComponent extends CBitrixComponent
{
    private const PAGE_SIZE = 10;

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
        $page = max(1, (int) ($this->request['page'] ?? 1));
        $filter = $this->filter($query);
        $total = $this->total($filter);
        $pages = $total > 0 ? (int) ceil($total / self::PAGE_SIZE) : 0;
        if ($pages > 0 && $page > $pages) {
            $page = $pages;
        }

        $rows = [];
        if ($total > 0) {
            $direction = $order === 'desc' ? 'DESC' : 'ASC';
            $list = UserTable::getList([
                'filter' => $filter,
                'select' => self::FIELDS,
                'order' => [
                    'LAST_NAME' => $direction,
                    'NAME' => $direction,
                    'SECOND_NAME' => $direction,
                    'ID' => 'ASC',
                ],
                'limit' => self::PAGE_SIZE,
                'offset' => ($page - 1) * self::PAGE_SIZE,
                'data_doubling' => false,
            ]);
            while ($user = $list->fetch()) {
                if (is_array($user)) {
                    $rows[] = $this->row($user);
                }
            }
        }

        $links = [];
        foreach ($this->pageLinks($page, $pages) as $number) {
            $links[] = [
                'page' => $number,
                'url' => $this->url($query, $order, $number),
                'current' => $number === $page,
            ];
        }

        $this->arResult = [
            'QUERY' => $query,
            'ORDER' => $order,
            'ROWS' => $rows,
            'LINKS' => $links,
            'SORT_URL' => $this->url($query, $order === 'desc' ? 'asc' : 'desc', 1),
            'RESET_URL' => '/employers/',
        ];
        $this->includeComponentTemplate();
    }

    private function query(): string
    {
        $query = trim((string) ($this->request['q'] ?? ''));
        if (mb_strlen($query) > 100) {
            $query = mb_substr($query, 0, 100);
        }

        return $query;
    }

    /**
     * @return array<int|string, mixed>
     */
    private function filter(string $query): array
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
        $words = preg_split('/\s+/u', $query, -1, PREG_SPLIT_NO_EMPTY);
        if (!is_array($words)) {
            return $filter;
        }
        foreach (array_slice($words, 0, 8) as $word) {
            if (mb_strlen($word) > 50) {
                $word = mb_substr($word, 0, 50);
            }
            $filter[] = [
                'LOGIC' => 'OR',
                '%NAME' => $word,
                '%LAST_NAME' => $word,
                '%SECOND_NAME' => $word,
                '%EMAIL' => $word,
                '%WORK_PHONE' => $word,
                '%PERSONAL_PHONE' => $word,
                '%PERSONAL_MOBILE' => $word,
                '%UF_INNER_PHONE' => $word,
                '%WORK_DEPARTMENT' => $word,
            ];
        }

        return $filter;
    }

    /**
     * @param array<int|string, mixed> $filter
     */
    private function total(array $filter): int
    {
        $row = UserTable::query()
            ->setFilter($filter)
            ->disableDataDoubling()
            ->addSelect(new ExpressionField('CNT', 'COUNT(1)'))
            ->exec()
            ->fetch();

        return (int) (is_array($row) ? ($row['CNT'] ?? 0) : 0);
    }

    /**
     * @return list<int>
     */
    private function pageLinks(int $page, int $pages): array
    {
        if ($pages < 2) {
            return [];
        }
        $start = max(1, $page - 2);
        $end = min($pages, $start + 4);
        $start = max(1, $end - 4);
        $links = [];
        for ($number = $start; $number <= $end; $number++) {
            $links[] = $number;
        }

        return $links;
    }

    private function url(string $query, string $order, int $page): string
    {
        $params = [];
        if ($query !== '') {
            $params['q'] = $query;
        }
        if ($order === 'desc') {
            $params['order'] = 'desc';
        }
        if ($page > 1) {
            $params['page'] = $page;
        }
        if ($params === []) {
            return '/employers/';
        }

        return '/employers/?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    private function row(array $user): array
    {
        $photo = $this->photo($user['PERSONAL_PHOTO'] ?? 0);
        if ($photo === '') {
            $photo = SITE_TEMPLATE_PATH . '/images/avatar.png';
        }

        return [
            'id' => (int) ($user['ID'] ?? 0),
            'name' => $this->fullName($user),
            'position' => $this->text($user['WORK_POSITION'] ?? ''),
            'department' => $this->text($user['WORK_DEPARTMENT'] ?? ''),
            'photo' => $photo,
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

    private function photo(mixed $fileId): string
    {
        $id = (int) $fileId;
        if ($id < 1) {
            return '';
        }
        $resized = \CFile::ResizeImageGet(
            $id,
            ['width' => 230, 'height' => 230],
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

    private function mailHref(string $email): string
    {
        if (preg_match('/^[^\s<>"\']+@[^\s<>"\']+$/', $email) !== 1) {
            return '';
        }

        return 'mailto:' . $email;
    }
}
