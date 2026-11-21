<?php

// Access: CLI only. This directory is reachable by HTTP, so a browser gets 403.

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Forbidden';
    exit(1);
}

$script = $_SERVER['SCRIPT_FILENAME'] ?? '';
if ($script === '' || realpath($script) !== realpath(__FILE__)) {
    fwrite(STDERR, "Run this file directly.\n");
    exit(1);
}

if (!in_array('--local', $argv ?? [], true)) {
    fwrite(STDERR, "Refusing to run without --local\n");
    exit(1);
}

$documentRoot = dirname(__DIR__, 2);
$_SERVER['DOCUMENT_ROOT'] = $documentRoot;
define('NO_KEEP_STATISTIC', true);
define('NOT_CHECK_PERMISSIONS', true);
define('BX_CRONTAB', true);
define('NO_AGENT_CHECK', true);
define('DisableEventsCheck', true);

require $documentRoot . '/bitrix/modules/main/include/prolog_before.php';

use Belveb\Vacancies\ApplicationInput;
use Belveb\Vacancies\ApplicationService;
use Belveb\Vacancies\ApplicationTable;
use Belveb\Vacancies\Iblocks;
use Belveb\VacanciesInstaller;
use Bitrix\Main\GroupTable;
use Bitrix\Main\UserTable;

$purge = in_array('--purge', $argv ?? [], true);
$vacancyIblock = Iblocks::vacanciesId();
$departmentIblock = Iblocks::departmentsId();
if ($vacancyIblock === null || $departmentIblock === null || !VacanciesInstaller::tableReady()) {
    fwrite(STDERR, "Vacancies storage is not installed\n");
    exit(1);
}

$adminId = 0;
if ($purge) {
    $admin = UserTable::getList([
        'filter' => ['=ACTIVE' => 'Y', '=GROUPS.GROUP_ID' => 1],
        'select' => ['ID'],
        'limit' => 1,
    ])->fetch();
    $adminId = is_array($admin) ? (int) $admin['ID'] : 0;
    if ($adminId < 1) {
        fwrite(STDERR, "Administrator was not found\n");
        exit(1);
    }
}

$ids = static function (int $iblockId): array {
    $found = [];
    $rows = \CIBlockElement::GetList([], [
        'IBLOCK_ID' => $iblockId,
        '%XML_ID' => 'demo-',
        'CHECK_PERMISSIONS' => 'N',
    ], false, false, ['ID', 'XML_ID']);
    while ($row = $rows->Fetch()) {
        $xml = (string) ($row['XML_ID'] ?? '');
        if (str_starts_with($xml, 'demo-')) {
            $found[$xml] = (int) $row['ID'];
        }
    }

    return $found;
};

if ($purge) {
    $vacancyIds = array_values($ids($vacancyIblock));
    if ($vacancyIds !== []) {
        $applications = ApplicationTable::getList([
            'filter' => ['@VACANCY_ID' => $vacancyIds],
            'select' => ['ID'],
        ]);
        while ($row = $applications->fetch()) {
            ApplicationService::delete((int) $row['ID'], $adminId);
        }
    }
    foreach ([$vacancyIblock, $departmentIblock] as $iblockId) {
        foreach ($ids($iblockId) as $id) {
            if (!\CIBlockElement::Delete($id)) {
                fwrite(STDERR, "Element {$id} was not deleted\n");
                exit(1);
            }
        }
    }
    echo "purged\n";
}

$groupId = static function (string $code): int {
    $row = GroupTable::getList([
        'filter' => ['=STRING_ID' => $code],
        'select' => ['ID'],
        'limit' => 1,
    ])->fetch();
    if (!is_array($row)) {
        fwrite(STDERR, "Group {$code} was not found\n");
        exit(1);
    }

    return (int) $row['ID'];
};
$editor = $groupId(VacanciesInstaller::GROUP_CODE);
$employer = $groupId('employer');

$userId = static function (string $login, string $last, string $first, array $groups, string $email): int {
    $existing = UserTable::getList([
        'filter' => ['=LOGIN' => $login],
        'select' => ['ID'],
        'limit' => 1,
    ])->fetch();
    if (is_array($existing)) {
        return (int) $existing['ID'];
    }
    $user = new \CUser();
    $id = (int) $user->Add([
        'LOGIN' => $login,
        'EMAIL' => $email,
        'PASSWORD' => 'VacanciesDemo1!',
        'CONFIRM_PASSWORD' => 'VacanciesDemo1!',
        'ACTIVE' => 'Y',
        'NAME' => $first,
        'LAST_NAME' => $last,
        'WORK_POSITION' => 'Специалист',
        'WORK_DEPARTMENT' => 'Демо',
        'GROUP_ID' => $groups,
    ]);
    if ($id < 1) {
        fwrite(STDERR, (string) $user->LAST_ERROR . "\n");
        exit(1);
    }

    return $id;
};
$hrId = $userId('hr.demo', 'Демо', 'HR', [$editor], 'hr.demo@example.local');
$hr2Id = $userId('hr2.demo', 'Демо', 'HR2', [$editor], 'hr2.demo@example.local');
$people = [
    $userId('vacancy.demo.1', 'Иванова', 'Анна', [$employer], 'vacancy.demo.1@example.local'),
    $userId('vacancy.demo.2', 'Петров', 'Илья', [$employer], 'vacancy.demo.2@example.local'),
    $userId('vacancy.demo.3', 'Сидорова', 'Ольга', [$employer], 'vacancy.demo.3@example.local'),
];

$enumProperty = \CIBlockProperty::GetList([], [
    'IBLOCK_ID' => $vacancyIblock,
    'CODE' => 'IS_MANAGERIAL',
])->Fetch();
$enum = is_array($enumProperty)
    ? \CIBlockPropertyEnum::GetList([], ['PROPERTY_ID' => (int) $enumProperty['ID'], 'XML_ID' => 'Y'])->Fetch()
    : false;
if (!is_array($enum)) {
    fwrite(STDERR, "Managerial enum is missing\n");
    exit(1);
}
$central = Iblocks::sectionId(Iblocks::SECTION_CENTRAL);
$service = Iblocks::sectionId(Iblocks::SECTION_SERVICE);
if ($central === null || $service === null) {
    fwrite(STDERR, "Vacancy sections are missing\n");
    exit(1);
}

$element = new \CIBlockElement();
$ensure = static function (int $iblockId, string $xml, string $name, array $fields) use ($element, $ids): int {
    $existing = $ids($iblockId);
    if (isset($existing[$xml])) {
        return $existing[$xml];
    }
    $fields['IBLOCK_ID'] = $iblockId;
    $fields['XML_ID'] = $xml;
    $fields['NAME'] = $name;
    $id = (int) $element->Add($fields);
    if ($id < 1) {
        fwrite(STDERR, (string) $element->LAST_ERROR . "\n");
        exit(1);
    }
    echo "created {$xml}\n";

    return $id;
};

$departments = [];
foreach ([
    'demo-dept-it' => 'Управление информационных технологий',
    'demo-dept-retail' => 'Управление розничного бизнеса',
    'demo-dept-hr' => 'Отдел кадров',
] as $xml => $name) {
    $departments[] = $ensure($departmentIblock, $xml, $name, ['ACTIVE' => 'Y']);
}

$samples = [
    $documentRoot . '/local/tools/vacancy-samples/brief.pdf',
    $documentRoot . '/local/tools/vacancy-samples/form.docx',
    $documentRoot . '/local/tools/vacancy-samples/sheet.xlsx',
];
$documents = static function (int $count) use ($samples): array {
    $files = [];
    for ($i = 0; $i < $count; $i++) {
        $file = \CFile::MakeFileArray($samples[$i]);
        if (!is_array($file)) {
            fwrite(STDERR, "Sample file is missing\n");
            exit(1);
        }
        $files[] = $file;
    }

    return $files;
};

$plan = [
    ['demo-vac-01', 'Системный аналитик', $central, 'Минск', false, 1, 'Y', $hrId, false],
    ['demo-vac-02', 'Специалист по тестированию', $central, 'Минск', false, 0, 'Y', $hrId, false],
    ['demo-vac-03', 'Экономист', $central, 'Минск', false, 0, 'Y', $hrId, true],
    ['demo-vac-04', 'Бухгалтер', $central, 'Минск', false, 2, 'Y', $hrId, false],
    ['demo-vac-05', 'Начальник отдела', $central, 'Минск', true, 0, 'Y', $hrId, false],
    ['demo-vac-06', 'Архивная должность', $central, 'Минск', false, 0, 'N', $hrId, false],
    ['demo-vac-07', 'Кредитный специалист', $central, 'Гомель', false, 0, 'Y', $hrId, false],
    ['demo-vac-08', 'Администратор офиса', $service, 'Минск', false, 3, 'Y', $hrId, false],
    ['demo-vac-09', 'Управляющий офисом', $service, 'Брест', true, 0, 'Y', $hrId, false],
    ['demo-vac-10', 'Специалист контакт-центра', $service, 'Минск', false, 0, 'Y', $hr2Id, false],
];
$vacancies = [];
foreach ($plan as $index => $item) {
    [$xml, $name, $section, $city, $managerial, $docs, $active, $responsible, $empty] = $item;
    $props = [
        'DEPARTMENT' => $departments[$index % count($departments)],
        'CITY' => $city,
        'LOCATION' => $city . ', пр-т Независимости, 1',
        'DATE' => date('d.m.Y'),
        'RESPONSIBLE' => $responsible,
        'RESPONSE_EMAIL' => $responsible === $hr2Id ? 'hr2.demo@example.local' : 'hr.demo@example.local',
        'TASKS' => ['VALUE' => ['TEXT' => '<p>Задачи</p>', 'TYPE' => 'HTML']],
        'REQUIREMENTS' => ['VALUE' => ['TEXT' => '<p>Требования</p>', 'TYPE' => 'HTML']],
    ];
    if ($managerial) {
        $props['IS_MANAGERIAL'] = (int) $enum['ID'];
    }
    if (!$empty) {
        $props['COMPETENCIES'] = ['VALUE' => ['TEXT' => '<p>Компетенции</p>', 'TYPE' => 'HTML']];
        $props['OFFER'] = ['VALUE' => ['TEXT' => '<p>Мы предлагаем</p>', 'TYPE' => 'HTML']];
    }
    if ($docs > 0) {
        $props['DOCUMENTS'] = $documents($docs);
    }
    $vacancies[$xml] = $ensure($vacancyIblock, $xml, $name, [
        'ACTIVE' => $active,
        'IBLOCK_SECTION_ID' => $section,
        'PROPERTY_VALUES' => $props,
    ]);
}

$apply = static function (int $userId, string $xml, ?string $resume) use ($vacancies, $samples): void {
    $vacancyId = $vacancies[$xml];
    if (ApplicationService::hasApplied($userId, $vacancyId)) {
        return;
    }
    $file = null;
    if ($resume !== null) {
        $file = \CFile::MakeFileArray($resume);
        if (!is_array($file)) {
            fwrite(STDERR, "Resume sample is missing\n");
            exit(1);
        }
    }
    ApplicationService::submit(new ApplicationInput($vacancyId, $userId, 'Демо-отклик', $file, true));
    echo "applied {$xml}\n";
};
$apply($people[0], 'demo-vac-01', $samples[0]);
$apply($people[1], 'demo-vac-02', null);
$apply($people[2], 'demo-vac-10', null);
echo "ok\n";
