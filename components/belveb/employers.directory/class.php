<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Absence\Badge;
use Belveb\JobInstruction;
use Belveb\People\DirectorySearch;
use Belveb\People\Employees;
use Belveb\User\Avatar;
use Belveb\User\ColleagueVisibility;
use Belveb\User\MobPhones;
use Belveb\User\MobPhonesDisplay;
use Belveb\User\WorkPhones;
use Belveb\User\WorkPhonesDisplay;
use Belveb\User\ProfilePage;
use Bitrix\Main\UserTable;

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
        'UF_JOB_INSTRUCTION',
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
            'select' => WorkPhonesDisplay::appendSelect(MobPhonesDisplay::appendSelect(
                array_values(array_unique(array_merge(self::FIELDS, Avatar::select())))
            )),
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
        if ($query !== '') {
            DirectorySearch::applyUserListRuntime($listQuery, $query);
        }

        $users = [];
        if ($filter !== null) {
            $list = UserTable::getList($listQuery);
            while ($user = $list->fetch()) {
                if (is_array($user)) {
                    $users[] = $user;
                }
            }
            if ($query !== '') {
                $users = Employees::filterDirectoryResults($users, $query);
            }
        }
        $viewerId = (int) $USER->GetID();
        $rows = $this->rows($users, $viewerId);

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
        if (mb_strlen($query) < DirectorySearch::MIN_QUERY_LENGTH) {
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
        return Employees::listFilter($query);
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
    private function rows(array $users, int $viewerId): array
    {
        $visibility = ColleagueVisibility::viewer();
        $views = [];
        foreach (Avatar::viewMany($users, 50, $visibility) as $view) {
            $views[$view['id']] = $view;
        }
        $instructions = JobInstruction::summaries($this->instructionIds($users));
        $absenceIds = [];
        foreach ($users as $user) {
            $absenceIds[] = (int) ($user['ID'] ?? 0);
        }
        $absences = Badge::forUsers($absenceIds);

        $mobVisibleIds = [];
        foreach ($users as $user) {
            $id = (int) ($user['ID'] ?? 0);
            if ($id > 0 && $visibility->canSeeMobile($id)) {
                $mobVisibleIds[] = $id;
            }
        }
        $mobPhonesByUser = MobPhones::valuesForUsers($mobVisibleIds);

        $workPhoneIds = [];
        foreach ($users as $user) {
            $id = (int) ($user['ID'] ?? 0);
            if ($id > 0 && $visibility->canSeeWorkPhone($id)) {
                $workPhoneIds[] = $id;
            }
        }
        $workPhonesByUser = WorkPhones::valuesForUsers($workPhoneIds);

        $rows = [];
        foreach ($users as $user) {
            $id = (int) ($user['ID'] ?? 0);
            $rows[] = $this->row(
                $user,
                $views[$id] ?? Avatar::unnamed($id, $this->fullName($user), 50, $visibility),
                $visibility,
                $instructions,
                $absences[$id] ?? null,
                $viewerId,
                $mobPhonesByUser,
                $workPhonesByUser,
            );
        }

        return $rows;
    }

    /**
     * @param list<array<string, mixed>> $users
     * @return list<int>
     */
    private function instructionIds(array $users): array
    {
        $ids = [];
        foreach ($users as $user) {
            $id = JobInstruction::linkId($user['UF_JOB_INSTRUCTION'] ?? null);
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }

        return array_values($ids);
    }

    /**
     * @param array<string, mixed> $user
     * @param array<string, mixed> $avatar
     * @param array<int, array{name: string, version: string, preview: string}> $instructions
     * @return array<string, mixed>
     */
    private function row(
        array $user,
        array $avatar,
        ColleagueVisibility $visibility,
        array $instructions,
        ?array $absence = null,
        int $viewerId = 0,
        array $mobPhonesByUser = [],
        array $workPhonesByUser = [],
    ): array {
        $id = (int) ($user['ID'] ?? 0);
        $phoneFields = $visibility->phones(
            $id,
            $this->text($user['WORK_PHONE'] ?? ''),
            $this->text($user['PERSONAL_MOBILE'] ?? ''),
            $this->text($user['PERSONAL_PHONE'] ?? '')
        );
        $workExtras = $visibility->canSeeWorkPhone($id)
            ? ($workPhonesByUser[$id] ?? WorkPhones::list($user[WorkPhones::FIELD] ?? null))
            : [];
        $linkId = JobInstruction::linkId($user['UF_JOB_INSTRUCTION'] ?? null);
        $duties = JobInstruction::directoryFields($instructions[$linkId] ?? null);

        return [
            'id' => $id,
            'profileUrl' => $id === $viewerId ? ProfilePage::OWN_URL : ProfilePage::url($id),
            'name' => $this->fullName($user),
            'position' => $this->text($user['WORK_POSITION'] ?? ''),
            'department' => $this->text($user['WORK_DEPARTMENT'] ?? ''),
            'avatar' => $avatar,
            'email' => $this->text($user['EMAIL'] ?? ''),
            'emailHref' => $this->mailHref($this->text($user['EMAIL'] ?? '')),
            'phones' => WorkPhonesDisplay::directoryContactLinks(
                $phoneFields['work'],
                $workExtras,
                $phoneFields['mobile'],
                $visibility->canSeeMobile($id)
                    ? ($mobPhonesByUser[$id] ?? MobPhones::list($user[MobPhones::FIELD] ?? null))
                    : null,
                $visibility->canSeeMobile($id),
            ),
            'inner' => $this->text($user['UF_INNER_PHONE'] ?? ''),
            'address' => $this->text($user['UF_ADDRESS'] ?? ''),
            'birthday' => $visibility->birthdayLabel($user['PERSONAL_BIRTHDAY'] ?? null, $id),
            'instructionName' => $duties['instructionName'],
            'instructionVersion' => $duties['instructionVersion'],
            'instructionPreview' => $duties['instructionPreview'],
            'absence' => $absence,
        ];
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

    private function mailHref(string $email): string
    {
        if (preg_match('/^[^\s<>"\']+@[^\s<>"\']+$/', $email) !== 1) {
            return '';
        }

        return 'mailto:' . $email;
    }
}
