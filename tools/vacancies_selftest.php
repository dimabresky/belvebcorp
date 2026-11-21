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

use Belveb\Vacancies\Access;
use Belveb\Vacancies\AdminQuery;
use Belveb\Vacancies\Applicant;
use Belveb\Vacancies\ApplicationInput;
use Belveb\Vacancies\ApplicationMailer;
use Belveb\Vacancies\ApplicationService;
use Belveb\Vacancies\ApplicationTable;
use Belveb\Vacancies\Files;
use Belveb\Vacancies\Iblocks;
use Belveb\Vacancies\Settings;
use Belveb\Vacancies\VacanciesAdminEvents;
use Belveb\Vacancies\VacanciesException;
use Belveb\Vacancies\VacancyCard;
use Belveb\Vacancies\VacancyCatalog;
use Belveb\Vacancies\VacancyAdminEvents;
use Belveb\Vacancies\VacancyEvents;
use Belveb\Vacancies\VacancyFilter;
use Belveb\Vacancies\VacancyReader;
use Belveb\VacanciesIblockInstaller;
use Belveb\VacanciesInstaller;
use Bitrix\Main\Application;
use Bitrix\Main\Config\Option;
use Bitrix\Main\FileTable;
use Bitrix\Main\GroupTable;
use Bitrix\Main\Type\DateTime;
use Bitrix\Main\UserTable;

$failed = false;
$check = static function (string $name, bool $ok) use (&$failed): void {
    echo ($ok ? 'ok' : 'FAIL') . ' ' . $name . PHP_EOL;
    if (!$ok) {
        $failed = true;
    }
};
$skip = static function (string $name, string $reason): void {
    echo 'skip ' . $name . ': ' . $reason . PHP_EOL;
};

$vacancyIblock = Iblocks::vacanciesId();
$departmentIblock = Iblocks::departmentsId();
$check('iblock ids', $vacancyIblock !== null && $departmentIblock !== null);
if ($vacancyIblock === null || $departmentIblock === null) {
    exit(1);
}

$type = \CIBlockType::GetByID(Iblocks::TYPE_ID)->Fetch();
$check('type sections', is_array($type) && (string) ($type['SECTIONS'] ?? '') === 'Y');

$expect = [
    'DEPARTMENT' => ['E', 'N', ''],
    'CITY' => ['S', 'N', ''],
    'LOCATION' => ['S', 'N', ''],
    'DATE' => ['S', 'N', 'Date'],
    'IS_MANAGERIAL' => ['L', 'N', ''],
    'RESPONSIBLE' => ['S', 'N', null],
    'RESPONSE_EMAIL' => ['S', 'N', ''],
    'TASKS' => ['S', 'N', 'HTML'],
    'REQUIREMENTS' => ['S', 'N', 'HTML'],
    'COMPETENCIES' => ['S', 'N', 'HTML'],
    'OFFER' => ['S', 'N', 'HTML'],
    'DOCUMENTS' => ['F', 'Y', ''],
];
$properties = [];
$rows = \CIBlockProperty::GetList(['SORT' => 'ASC'], ['IBLOCK_ID' => $vacancyIblock]);
while ($property = $rows->Fetch()) {
    $code = (string) ($property['CODE'] ?? '');
    if ($code !== '') {
        $properties[$code] = $property;
    }
}
$propertiesOk = !isset($properties['OFFICE_TYPE']);
foreach ($expect as $code => $spec) {
    $property = $properties[$code] ?? null;
    $userType = is_array($property) ? (string) ($property['USER_TYPE'] ?? '') : '';
    $typeOk = $spec[2] === null
        ? ($userType === 'employee' || $userType === 'UserID')
        : $userType === $spec[2];
    if (
        !is_array($property)
        || (string) $property['PROPERTY_TYPE'] !== $spec[0]
        || (string) $property['MULTIPLE'] !== $spec[1]
        || !$typeOk
    ) {
        $propertiesOk = false;
    }
}
$check('properties', $propertiesOk);
$check(
    'department link',
    (int) ($properties['DEPARTMENT']['LINK_IBLOCK_ID'] ?? 0) === $departmentIblock
);
$responsibleType = (string) ($properties['RESPONSIBLE']['USER_TYPE'] ?? '');
$check('responsible type', $responsibleType === 'employee' || $responsibleType === 'UserID');

foreach ([$vacancyIblock => 'vacancies', $departmentIblock => 'departments'] as $iblockId => $label) {
    $iblock = \CIBlock::GetList([], ['ID' => $iblockId, 'CHECK_PERMISSIONS' => 'N'])->Fetch();
    $check($label . ' list mode', is_array($iblock) && (string) ($iblock['LIST_MODE'] ?? '') === 'C');
}
$vacancyFields = \CIBlock::GetFields($vacancyIblock);
$departmentFields = \CIBlock::GetFields($departmentIblock);
$check('vacancy section required', (string) ($vacancyFields['IBLOCK_SECTION']['IS_REQUIRED'] ?? '') === 'Y');
$check('department section optional', (string) ($departmentFields['IBLOCK_SECTION']['IS_REQUIRED'] ?? '') !== 'Y');

$againTable = (new VacanciesInstaller())->install();
$againIblock = (new VacanciesIblockInstaller())->install();
$check(
    'installers rerun',
    $againTable['created'] === []
    && $againIblock['departments']['created'] === false
    && $againIblock['vacancies']['created'] === false
    && $againIblock['sections'] === []
    && $againIblock['properties'] === []
);

$codes = array_column(Iblocks::sections(), 'code');
$check('vacancy sections', in_array(Iblocks::SECTION_CENTRAL, $codes, true) && in_array(Iblocks::SECTION_SERVICE, $codes, true));
$departmentSection = \CIBlockSection::GetList([], [
    'IBLOCK_ID' => $departmentIblock,
    'CHECK_PERMISSIONS' => 'N',
], false, ['ID'])->Fetch();
$check('department sections off', $departmentSection === false);

$check('table ready', VacanciesInstaller::tableReady());
$connection = Application::getConnection();
$helper = $connection->getSqlHelper();
$quotedTable = $helper->quote(ApplicationTable::getTableName());
foreach ([
    'ux_belveb_vacancy_app_once',
    'ix_belveb_vacancy_app_user',
    'ix_belveb_vacancy_app_list',
    'ix_belveb_vacancy_app_resp',
] as $index) {
    $found = $connection->query(
        'SHOW INDEX FROM ' . $quotedTable . " WHERE Key_name = '" . $helper->forSql($index) . "'"
    )->fetch();
    $check('index ' . $index, is_array($found));
}
$groupId = VacanciesInstaller::groupId();
$check('group', $groupId !== null);
if ($groupId !== null) {
    foreach ([$vacancyIblock, $departmentIblock] as $iblockId) {
        $perms = \CIBlock::GetGroupPermissions($iblockId);
        $right = '';
        if (is_array($perms)) {
            $right = (string) ($perms[$groupId] ?? $perms[(string) $groupId] ?? '');
        }
        $check('group W ' . $iblockId, $right === 'W');
    }
}
$mailTypeResult = \CEventType::GetList(['TYPE_ID' => VacanciesInstaller::MAIL_EVENT, 'LID' => 'ru']);
$mailType = is_object($mailTypeResult) ? $mailTypeResult->Fetch() : false;
$mailBy = 'id';
$mailOrder = 'asc';
$mailMessageResult = \CEventMessage::GetList($mailBy, $mailOrder, ['TYPE_ID' => VacanciesInstaller::MAIL_EVENT]);
$mailMessage = is_object($mailMessageResult) ? $mailMessageResult->Fetch() : false;
$check(
    'mail event',
    is_array($mailType)
    && is_array($mailMessage)
    && (string) ($mailMessage['EMAIL_TO'] ?? '') === '#EMAIL_TO#'
    && trim((string) ($mailMessage['BCC'] ?? '')) === ''
);

$centralId = Iblocks::sectionId(Iblocks::SECTION_CENTRAL);
if ($centralId === null || $groupId === null) {
    echo "FAIL storage is incomplete\n";
    exit(1);
}

$users = [];
$vacancies = [];
$departments = [];
$sections = [];
$applications = [];
$paths = [];
$fileIds = [];

$makeUser = static function (string $last, string $first, array $extra = []) use (&$users): int {
    $login = 'vacancies.selftest.' . bin2hex(random_bytes(4));
    $user = new \CUser();
    $id = (int) $user->Add(array_merge([
        'LOGIN' => $login,
        'EMAIL' => $login . '@example.com',
        'PASSWORD' => 'VacanciesSelftest1!',
        'CONFIRM_PASSWORD' => 'VacanciesSelftest1!',
        'ACTIVE' => 'Y',
        'NAME' => $first,
        'LAST_NAME' => $last,
        'WORK_POSITION' => 'Специалист',
        'WORK_DEPARTMENT' => 'Отдел',
    ], $extra));
    if ($id < 1) {
        throw new RuntimeException((string) $user->LAST_ERROR);
    }
    $users[] = $id;

    return $id;
};

$tempFile = static function (string $name, string $bytes, ?int $size = null) use (&$paths): array {
    $path = tempnam(sys_get_temp_dir(), 'vac');
    if (!is_string($path)) {
        throw new RuntimeException('temp file was not created');
    }
    $paths[] = $path;
    $handle = fopen($path, 'wb');
    if ($handle === false) {
        throw new RuntimeException('temp file was not opened');
    }
    fwrite($handle, $bytes);
    if ($size !== null) {
        ftruncate($handle, $size);
    }
    fclose($handle);
    clearstatcache(true, $path);

    return [
        'name' => $name,
        'type' => 'application/octet-stream',
        'tmp_name' => $path,
        'size' => (int) filesize($path),
        'error' => UPLOAD_ERR_OK,
    ];
};

$pdf = static function () use ($tempFile): array {
    return $tempFile('rules.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
};

$exceptionText = static function (): string {
    global $APPLICATION;
    $exception = is_object($APPLICATION) ? $APPLICATION->GetException() : null;

    return is_object($exception) ? (string) $exception->GetString() : '';
};

$resetException = static function (): void {
    global $APPLICATION;
    if (is_object($APPLICATION) && method_exists($APPLICATION, 'ResetException')) {
        $APPLICATION->ResetException();
    }
};

$filterJunk = VacancyFilter::fromRequest([
    'tab' => 'nope',
    'sort' => 'zzz',
    'page' => -5,
    'q' => 'а',
    'city' => str_repeat('x', 500),
    'dept' => -2,
    'manager' => '0',
]);
$filterLong = VacancyFilter::fromRequest(['q' => str_repeat('б', 500)]);
$check(
    'filter defaults',
    $filterJunk->tab === VacancyFilter::TAB_DEFAULT
    && $filterJunk->sort === VacancyFilter::SORT_NEW
    && $filterJunk->page === 1
    && $filterJunk->q === ''
    && mb_strlen($filterJunk->city) === VacancyFilter::QUERY_MAX
    && $filterJunk->departmentId === 0
    && $filterJunk->managerial === false
    && mb_strlen($filterLong->q) === VacancyFilter::QUERY_MAX
    && $filterJunk->toQuery() === ['city' => str_repeat('x', VacancyFilter::QUERY_MAX)]
);

$connection->startTransaction();
try {
    $now = new DateTime();
    $applicationBase = [
        'VACANCY_ID' => 990000001,
        'USER_ID' => 990000002,
        'STATUS' => ApplicationTable::STATUS_NEW,
        'SNAP_VACANCY_NAME' => 'Должность',
        'SNAP_FULL_NAME' => 'Иванов Иван',
        'CONSENT_AT' => $now,
        'CREATED_AT' => $now,
    ];
    $requiredOk = true;
    foreach (['VACANCY_ID', 'USER_ID', 'SNAP_FULL_NAME', 'CONSENT_AT'] as $field) {
        $fields = $applicationBase;
        unset($fields[$field]);
        try {
            $result = ApplicationTable::add($fields);
            if ($result->isSuccess()) {
                $applications[] = (int) $result->getId();
                $requiredOk = false;
            }
        } catch (\Throwable) {
        }
    }
    $check('required columns', $requiredOk);
    $inserted = ApplicationTable::add($applicationBase);
    $check('application insert', $inserted->isSuccess());
    if ($inserted->isSuccess()) {
        $applications[] = (int) $inserted->getId();
    }
    $uniqueOk = !$inserted->isSuccess();
    if ($inserted->isSuccess()) {
        $uniqueOk = true;
        try {
            $duplicate = ApplicationTable::add($applicationBase);
            if ($duplicate->isSuccess()) {
                $applications[] = (int) $duplicate->getId();
                $uniqueOk = false;
            }
        } catch (\Throwable) {
        }
    }
    $check('unique application', $uniqueOk);

    $hrEmail = 'hr.person.' . bin2hex(random_bytes(3)) . '@example.com';
    $hrPhone = '+375290000001';
    $hrId = $makeUser('Вакансиева', 'Анна', [
        'GROUP_ID' => [$groupId],
        'EMAIL' => $hrEmail,
        'PERSONAL_PHONE' => $hrPhone,
    ]);
    $outsiderId = $makeUser('Чужой', 'Пётр');
    $inactiveId = $makeUser('Архивный', 'Иван', ['ACTIVE' => 'N']);

    $departmentElement = new \CIBlockElement();
    $departmentId = (int) $departmentElement->Add([
        'IBLOCK_ID' => $departmentIblock,
        'NAME' => 'Отдел самопроверки',
        'ACTIVE' => 'Y',
    ]);
    if ($departmentId < 1) {
        throw new RuntimeException((string) $departmentElement->LAST_ERROR);
    }
    $departments[] = $departmentId;

    $enumProperty = \CIBlockProperty::GetList([], [
        'IBLOCK_ID' => $vacancyIblock,
        'CODE' => 'IS_MANAGERIAL',
    ])->Fetch();
    $enum = is_array($enumProperty)
        ? \CIBlockPropertyEnum::GetList([], [
            'PROPERTY_ID' => (int) $enumProperty['ID'],
            'XML_ID' => 'Y',
        ])->Fetch()
        : false;
    if (!is_array($enum)) {
        throw new RuntimeException('Managerial enum is missing');
    }

    $document = $pdf();
    $baseProps = [
        'DEPARTMENT' => $departmentId,
        'CITY' => 'Минск   город',
        'DATE' => date('d.m.Y'),
        'RESPONSIBLE' => $hrId,
        'RESPONSE_EMAIL' => 'responses@example.com',
        'TASKS' => ['VALUE' => ['TEXT' => '<p>Задачи</p>', 'TYPE' => 'HTML']],
        'REQUIREMENTS' => ['VALUE' => ['TEXT' => '<p>Требования</p>', 'TYPE' => 'HTML']],
        'IS_MANAGERIAL' => (int) $enum['ID'],
        'DOCUMENTS' => [$document],
    ];
    $element = new \CIBlockElement();
    $vacancyId = (int) $element->Add([
        'IBLOCK_ID' => $vacancyIblock,
        'NAME' => 'Главный специалист',
        'ACTIVE' => 'Y',
        'IBLOCK_SECTION_ID' => $centralId,
        'PROPERTY_VALUES' => $baseProps,
    ]);
    if ($vacancyId < 1) {
        throw new RuntimeException((string) $element->LAST_ERROR);
    }
    $vacancies[] = $vacancyId;

    $published = null;
    foreach (VacancyCatalog::published() as $row) {
        if ((int) $row['id'] === $vacancyId) {
            $published = $row;
        }
    }
    $documentRow = is_array($published) ? ($published['documents'][0] ?? null) : null;
    $check('published row', is_array($published)
        && $published['office'] === Iblocks::SECTION_CENTRAL
        && $published['managerial'] === true
        && $published['responseEmail'] === 'responses@example.com'
        && $published['city'] === 'Минск город'
        && $published['departmentName'] === 'Отдел самопроверки'
        && $published['tasks'] === '<p>Задачи</p>'
        && is_array($published['contact'])
        && ($published['contact']['email'] ?? '') === $hrEmail
        && ($published['contact']['email'] ?? '') !== $published['responseEmail']);
    $check('document meta', is_array($documentRow)
        && ($documentRow['ext'] ?? '') === 'pdf'
        && ($documentRow['name'] ?? '') !== ''
        && ($documentRow['sizeText'] ?? '') !== '');

    if (!$element->Update($vacancyId, ['NAME' => 'Новое имя вакансии'])) {
        throw new RuntimeException((string) $element->LAST_ERROR);
    }
    $renamed = false;
    foreach (VacancyCatalog::published() as $row) {
        if ((int) $row['id'] === $vacancyId && $row['name'] === 'Новое имя вакансии') {
            $renamed = true;
        }
    }
    $check('cache sees rename', $renamed);

    $otherSection = new \CIBlockSection();
    $otherId = (int) $otherSection->Add([
        'ACTIVE' => 'Y',
        'IBLOCK_ID' => $vacancyIblock,
        'NAME' => 'Прочее',
        'CODE' => 'selftest_other_' . bin2hex(random_bytes(3)),
        'SORT' => 300,
    ]);
    if ($otherId < 1) {
        throw new RuntimeException((string) $otherSection->LAST_ERROR);
    }
    $sections[] = $otherId;
    $movedId = (int) $element->Add([
        'IBLOCK_ID' => $vacancyIblock,
        'NAME' => 'Вне вкладок',
        'ACTIVE' => 'Y',
        'IBLOCK_SECTION_ID' => $centralId,
        'PROPERTY_VALUES' => [
            'DEPARTMENT' => $departmentId,
            'CITY' => 'Брест',
            'DATE' => date('d.m.Y'),
            'RESPONSIBLE' => $outsiderId,
            'RESPONSE_EMAIL' => 'other@example.com',
            'TASKS' => ['VALUE' => ['TEXT' => '<p>Задачи</p>', 'TYPE' => 'HTML']],
            'REQUIREMENTS' => ['VALUE' => ['TEXT' => '<p>Требования</p>', 'TYPE' => 'HTML']],
        ],
    ]);
    if ($movedId < 1) {
        throw new RuntimeException((string) $element->LAST_ERROR);
    }
    $vacancies[] = $movedId;
    \CIBlockElement::SetElementSection($movedId, [$otherId]);
    VacancyCatalog::clearCache();
    $movedSeen = false;
    $mainSeen = false;
    foreach (VacancyCatalog::published() as $row) {
        if ((int) $row['id'] === $movedId) {
            $movedSeen = true;
        }
        if ((int) $row['id'] === $vacancyId) {
            $mainSeen = true;
        }
    }
    $check('foreign section hidden', $movedSeen === false && $mainSeen === true);

    if (!$element->Update($vacancyId, ['ACTIVE' => 'N'])) {
        throw new RuntimeException((string) $element->LAST_ERROR);
    }
    $hidden = true;
    foreach (VacancyCatalog::published() as $row) {
        if ((int) $row['id'] === $vacancyId) {
            $hidden = false;
        }
    }
    $check('inactive hidden', $hidden);
    $yesterday = date('d.m.Y', strtotime('-1 day'));
    if (!$element->Update($vacancyId, ['ACTIVE' => 'Y', 'ACTIVE_TO' => $yesterday])) {
        throw new RuntimeException((string) $element->LAST_ERROR);
    }
    $expired = true;
    foreach (VacancyCatalog::published() as $row) {
        if ((int) $row['id'] === $vacancyId) {
            $expired = false;
        }
    }
    $check('expired hidden', $expired && VacancyCatalog::isPublished($vacancyId) === false);

    \CIBlockElement::SetPropertyValuesEx($vacancyId, $vacancyIblock, ['DATE' => '01.01.2020']);
    VacancyCatalog::clearCache();
    $dated = VacancyCatalog::byId($vacancyId);
    $check('property date', is_array($dated) && $dated['date'] === '2020-01-01' && $dated['managerial'] === true);
    \CIBlockElement::SetPropertyValuesEx($vacancyId, $vacancyIblock, ['DATE' => false]);
    VacancyCatalog::clearCache();
    $raw = \CIBlockElement::GetList([], [
        'ID' => $vacancyId,
        'CHECK_PERMISSIONS' => 'N',
    ], false, false, ['ID', 'DATE_CREATE'])->Fetch();
    $createdOn = is_array($raw) ? date('Y-m-d', strtotime((string) $raw['DATE_CREATE'])) : '';
    $cleared = VacancyCatalog::byId($vacancyId);
    $check('empty date', is_array($cleared) && $createdOn !== '' && $cleared['date'] === $createdOn);

    $refused = static function (array $fields, string $code) use (&$vacancies, $resetException, $exceptionText): bool {
        $resetException();
        $creator = new \CIBlockElement();
        $id = (int) $creator->Add($fields);
        if ($id > 0) {
            $vacancies[] = $id;

            return false;
        }
        $expected = (new VacanciesException($code))->getMessage();

        return $expected !== '' && str_contains($exceptionText(), $expected);
    };
    $valid = [
        'IBLOCK_ID' => $vacancyIblock,
        'NAME' => 'Проверка отказа',
        'ACTIVE' => 'Y',
        'IBLOCK_SECTION_ID' => $centralId,
    ];
    $validProps = [
        'DEPARTMENT' => $departmentId,
        'CITY' => 'Гродно',
        'DATE' => date('d.m.Y'),
        'RESPONSIBLE' => $hrId,
        'RESPONSE_EMAIL' => 'responses@example.com',
        'TASKS' => ['VALUE' => ['TEXT' => '<p>Задачи</p>', 'TYPE' => 'HTML']],
        'REQUIREMENTS' => ['VALUE' => ['TEXT' => '<p>Требования</p>', 'TYPE' => 'HTML']],
    ];
    $check('bad signature', $refused(array_merge($valid, [
        'PROPERTY_VALUES' => array_merge($validProps, [
            'DOCUMENTS' => [$tempFile('resume.pdf', "MZ\x90\x00not a pdf")],
        ]),
    ]), 'file_type'));
    $many = [];
    for ($i = 0; $i < 11; $i++) {
        $many[] = $pdf();
    }
    $check('documents max', $refused(array_merge($valid, [
        'PROPERTY_VALUES' => array_merge($validProps, ['DOCUMENTS' => $many]),
    ]), 'documents_max'));
    $check('file size', $refused(array_merge($valid, [
        'PROPERTY_VALUES' => array_merge($validProps, [
            'DOCUMENTS' => [$tempFile('large.pdf', '%PDF-1.4 ', Files::MAX_BYTES + 1)],
        ]),
    ]), 'file_size'));
    $check('inactive responsible', $refused(array_merge($valid, [
        'PROPERTY_VALUES' => array_merge($validProps, ['RESPONSIBLE' => $inactiveId]),
    ]), 'responsible_invalid'));
    $check('email required', $refused(array_merge($valid, [
        'PROPERTY_VALUES' => array_merge($validProps, ['RESPONSE_EMAIL' => '']),
    ]), 'response_email_invalid'));
    $check('section required', $refused([
        'IBLOCK_ID' => $vacancyIblock,
        'NAME' => 'Без раздела',
        'ACTIVE' => 'Y',
        'PROPERTY_VALUES' => $validProps,
    ], 'section_required'));

    $draft = new \CIBlockElement();
    $draftProps = $validProps;
    unset($draftProps['RESPONSE_EMAIL']);
    $draftId = (int) $draft->Add([
        'IBLOCK_ID' => $vacancyIblock,
        'NAME' => 'Черновик',
        'ACTIVE' => 'N',
        'IBLOCK_SECTION_ID' => $centralId,
        'PROPERTY_VALUES' => $draftProps,
    ]);
    $check('draft without email', $draftId > 0);
    if ($draftId > 0) {
        $vacancies[] = $draftId;
    }

    $foreignIblock = $vacancyIblock + $departmentIblock + 1000;
    $check(
        'foreign save',
        Iblocks::isOurs($foreignIblock) === false
        && VacancyEvents::onBeforeSave(['IBLOCK_ID' => $foreignIblock, 'NAME' => 'x']) === true
    );

    $deletable = (int) $element->Add([
        'IBLOCK_ID' => $vacancyIblock,
        'NAME' => 'Для удаления',
        'ACTIVE' => 'N',
        'IBLOCK_SECTION_ID' => $centralId,
        'PROPERTY_VALUES' => $draftProps,
    ]);
    if ($deletable < 1) {
        throw new RuntimeException((string) $element->LAST_ERROR);
    }
    $vacancies[] = $deletable;
    $application = ApplicationTable::add([
        'VACANCY_ID' => $deletable,
        'USER_ID' => $hrId,
        'STATUS' => ApplicationTable::STATUS_NEW,
        'SNAP_VACANCY_NAME' => 'Для удаления',
        'SNAP_FULL_NAME' => 'Вакансиева Анна',
        'CONSENT_AT' => $now,
        'CREATED_AT' => $now,
    ]);
    if (!$application->isSuccess()) {
        throw new RuntimeException(implode('; ', $application->getErrorMessages()));
    }
    $applicationId = (int) $application->getId();
    $applications[] = $applicationId;
    $resetException();
    $blockedVacancy = \CIBlockElement::Delete($deletable);
    $check(
        'vacancy with application',
        $blockedVacancy === false
        && str_contains($exceptionText(), (new VacanciesException('vacancy_has_applications'))->getMessage())
    );
    ApplicationTable::delete($applicationId);
    $applications = array_values(array_filter(
        $applications,
        static fn (int $id): bool => $id !== $applicationId
    ));
    $removed = \CIBlockElement::Delete($deletable);
    $check('vacancy without application', $removed === true);
    if ($removed) {
        $vacancies = array_values(array_filter($vacancies, static fn (int $id): bool => $id !== $deletable));
    }

    $resetException();
    $blockedDepartment = \CIBlockElement::Delete($departmentId);
    $check(
        'department with vacancy',
        $blockedDepartment === false
        && str_contains($exceptionText(), (new VacanciesException('department_has_vacancies'))->getMessage())
    );

    $snapshot = Applicant::snapshot($hrId);
    $missingUser = false;
    try {
        Applicant::snapshot(0);
    } catch (VacanciesException $exception) {
        $missingUser = $exception->error === 'user_not_found';
    }
    $check('snapshot', $snapshot['SNAP_FULL_NAME'] !== '' && $snapshot['SNAP_PHONE'] === $hrPhone && $missingUser);

    $check('phone order', Applicant::phone([
        'WORK_PHONE' => '1',
        'PERSONAL_MOBILE' => '2',
        'PERSONAL_PHONE' => '3',
    ]) === '1' && Applicant::phone([
        'PERSONAL_MOBILE' => '2',
        'PERSONAL_PHONE' => '3',
    ]) === '2' && Applicant::phone(['PERSONAL_PHONE' => '3']) === '3');

    $resumeId = Files::saveResume($pdf());
    $fileIds[] = $resumeId;
    $stored = FileTable::getById($resumeId)->fetch();
    $check(
        'resume stored',
        is_array($stored)
        && (string) ($stored['MODULE_ID'] ?? '') === Files::MODULE_ID
        && str_starts_with((string) ($stored['SUBDIR'] ?? ''), Files::RESUME_SUBDIR)
    );
    Files::delete($resumeId);
    $fileIds = array_values(array_filter($fileIds, static fn (int $id): bool => $id !== $resumeId));
    $check('resume deleted', FileTable::getById($resumeId)->fetch() === false);

    $adminId = 0;
    try {
        $admin = UserTable::getList([
            'filter' => ['=ACTIVE' => 'Y', '=GROUPS.GROUP_ID' => 1],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();
        if (is_array($admin)) {
            $adminId = (int) $admin['ID'];
        }
    } catch (\Throwable) {
        $adminId = 0;
    }
    if ($adminId < 1) {
        $skip('access admin', 'no administrator');
    } else {
        $check(
            'access admin',
            Access::canManage($adminId)
            && Access::canDelete($adminId)
            && Access::canEditSettings($adminId)
            && Access::scopeUserId($adminId) === null
        );
        $GLOBALS['USER'] = new \CUser();
        $authorized = $GLOBALS['USER']->Authorize($adminId);
        $adminFilter = ['IBLOCK_ID' => $vacancyIblock];
        VacancyEvents::restrictAdminList($adminFilter);
        $check(
            'access admin current',
            $authorized
            && Access::canManage()
            && Access::scopeUserId() === null
            && !array_key_exists('PROPERTY_RESPONSIBLE', $adminFilter)
            && VacancyAdminEvents::shouldRedirect('iblock_list_admin.php', $vacancyIblock, 0) === false
        );
        $GLOBALS['USER']->Logout();
    }

    $employerRow = GroupTable::getList([
        'filter' => ['=STRING_ID' => 'employer'],
        'select' => ['ID'],
        'limit' => 1,
    ])->fetch();
    $employerGroup = is_array($employerRow) ? (int) $employerRow['ID'] : 0;
    $staffId = $employerGroup > 0 ? $makeUser('Соискатель', 'Мария', ['GROUP_ID' => [$employerGroup]]) : 0;
    $otherHrId = $makeUser('Вторая', 'Елена', ['GROUP_ID' => [$groupId]]);
    $openId = (int) $element->Add([
        'IBLOCK_ID' => $vacancyIblock,
        'NAME' => 'Открытая вакансия',
        'ACTIVE' => 'Y',
        'IBLOCK_SECTION_ID' => $centralId,
        'PROPERTY_VALUES' => [
            'DEPARTMENT' => $departmentId,
            'CITY' => 'Минск',
            'DATE' => date('d.m.Y'),
            'RESPONSIBLE' => $hrId,
            'RESPONSE_EMAIL' => 'responses@example.com',
            'TASKS' => ['VALUE' => ['TEXT' => '<p>Задачи</p>', 'TYPE' => 'HTML']],
            'REQUIREMENTS' => ['VALUE' => ['TEXT' => '<p>Требования</p>', 'TYPE' => 'HTML']],
        ],
    ]);
    if ($openId < 1) {
        throw new RuntimeException((string) $element->LAST_ERROR);
    }
    $vacancies[] = $openId;
    $foreignVacancyId = (int) $element->Add([
        'IBLOCK_ID' => $vacancyIblock,
        'NAME' => 'Вакансия другого HR',
        'ACTIVE' => 'Y',
        'IBLOCK_SECTION_ID' => $centralId,
        'PROPERTY_VALUES' => [
            'DEPARTMENT' => $departmentId,
            'CITY' => 'Минск',
            'DATE' => date('d.m.Y'),
            'RESPONSIBLE' => $otherHrId,
            'RESPONSE_EMAIL' => 'other-hr@example.com',
            'TASKS' => ['VALUE' => ['TEXT' => '<p>Задачи</p>', 'TYPE' => 'HTML']],
            'REQUIREMENTS' => ['VALUE' => ['TEXT' => '<p>Требования</p>', 'TYPE' => 'HTML']],
        ],
    ]);
    if ($foreignVacancyId < 1) {
        throw new RuntimeException((string) $element->LAST_ERROR);
    }
    $vacancies[] = $foreignVacancyId;

    $refusedSubmit = static function (ApplicationInput $input, string $code): bool {
        try {
            $id = ApplicationService::submit($input);
            if ($id > 0) {
                return false;
            }
        } catch (VacanciesException $exception) {
            return $exception->error === $code;
        }

        return false;
    };
    $resume = $pdf();
    $appliedId = 0;
    if ($staffId > 0) {
        $appliedId = ApplicationService::submit(new ApplicationInput($openId, $staffId, "Строка\r\nдва", $resume, true));
        $applications[] = $appliedId;
    }
    $applied = $appliedId > 0 ? ApplicationTable::getById($appliedId)->fetch() : false;
    $resumeFileId = is_array($applied) ? (int) ($applied['RESUME_FILE_ID'] ?? 0) : 0;
    if ($resumeFileId > 0) {
        $fileIds[] = $resumeFileId;
    }
    $resumeRow = $resumeFileId > 0 ? FileTable::getById($resumeFileId)->fetch() : false;
    $check(
        'submit',
        $staffId > 0
        && is_array($applied)
        && (string) ($applied['STATUS'] ?? '') === ApplicationTable::STATUS_NEW
        && (string) ($applied['SNAP_FULL_NAME'] ?? '') !== ''
        && ($applied['CONSENT_AT'] ?? null) instanceof DateTime
        && (int) ($applied['RESPONSIBLE_ID'] ?? 0) === $hrId
        && is_array($resumeRow)
        && str_starts_with((string) ($resumeRow['SUBDIR'] ?? ''), Files::RESUME_SUBDIR)
    );
    $check('submit again', $staffId > 0 && $refusedSubmit(new ApplicationInput($openId, $staffId, '', null, true), 'already_applied'));
    $check('submit closed', $staffId > 0 && $refusedSubmit(new ApplicationInput($vacancyId, $staffId, '', null, true), 'vacancy_closed'));
    $check('submit consent', $staffId > 0 && $refusedSubmit(new ApplicationInput($foreignVacancyId, $staffId, '', null, false), 'consent_required'));
    $check('submit comment', $staffId > 0 && $refusedSubmit(new ApplicationInput($foreignVacancyId, $staffId, str_repeat('я', 2001), null, true), 'comment_too_long'));
    $check('submit file', $staffId > 0 && $refusedSubmit(
        new ApplicationInput($foreignVacancyId, $staffId, '', $tempFile('resume.xlsx', 'not-a-zip'), true),
        'file_type'
    ));
    $check('submit guest', $refusedSubmit(new ApplicationInput($openId, 0, '', null, true), 'not_employee'));

    $beforeFiles = 0;
    $fileCount = FileTable::getList([
        'filter' => ['%SUBDIR' => Files::RESUME_SUBDIR],
        'select' => ['ID'],
    ]);
    while ($fileCount->fetch()) {
        $beforeFiles++;
    }
    $raceOk = false;
    if ($staffId > 0) {
        $write = \Closure::bind(
            static function (array $fields, ?array $file): int {
                return ApplicationService::writeRow($fields, $file);
            },
            null,
            ApplicationService::class
        );
        try {
            $write([
                'VACANCY_ID' => $openId,
                'USER_ID' => $staffId,
                'STATUS' => ApplicationTable::STATUS_NEW,
                'SNAP_VACANCY_NAME' => 'Открытая вакансия',
                'SNAP_FULL_NAME' => 'Соискатель Мария',
                'CONSENT_AT' => new DateTime(),
                'CREATED_AT' => new DateTime(),
            ], $pdf());
        } catch (VacanciesException $exception) {
            $raceOk = $exception->error === 'already_applied';
        }
    }
    $afterFiles = 0;
    $fileCount = FileTable::getList([
        'filter' => ['%SUBDIR' => Files::RESUME_SUBDIR],
        'select' => ['ID'],
    ]);
    while ($fileCount->fetch()) {
        $afterFiles++;
    }
    $check('submit race', $raceOk && $beforeFiles === $afterFiles);

    $mailRow = null;
    $mailFiles = [];
    $events = $connection->query(
        "SELECT ID, C_FIELDS FROM b_event WHERE EVENT_NAME = '"
        . $helper->forSql(VacanciesInstaller::MAIL_EVENT) . "' ORDER BY ID DESC"
    );
    while ($event = $events->fetch()) {
        $packed = @unserialize((string) ($event['C_FIELDS'] ?? ''), ['allowed_classes' => false]);
        if (is_array($packed) && (string) ($packed['VACANCY_ID'] ?? '') === (string) $openId) {
            $mailRow = $packed;
            $attachments = $connection->query(
                'SELECT FILE_ID FROM b_event_attachment WHERE EVENT_ID = ' . (int) $event['ID']
            );
            while ($attachment = $attachments->fetch()) {
                $mailFiles[] = (int) ($attachment['FILE_ID'] ?? 0);
            }
            break;
        }
    }
    $check(
        'mail queued',
        is_array($applied)
        && (string) ($applied['MAIL_STATUS'] ?? '') === ApplicationTable::MAIL_QUEUED
        && is_array($mailRow)
        && !array_key_exists('BCC', $mailRow)
        && in_array($resumeFileId, $mailFiles, true)
    );
    \CIBlockElement::SetPropertyValuesEx($openId, $vacancyIblock, ['RESPONSE_EMAIL' => false]);
    $skipped = ApplicationMailer::send($appliedId);
    $skippedRow = ApplicationTable::getById($appliedId)->fetch();
    $check(
        'mail skipped',
        $skipped === ApplicationTable::MAIL_SKIPPED
        && is_array($skippedRow)
        && (string) ($skippedRow['MAIL_STATUS'] ?? '') === ApplicationTable::MAIL_SKIPPED
    );

    $foreignAppliedId = $staffId > 0
        ? ApplicationService::submit(new ApplicationInput($foreignVacancyId, $staffId, '', null, true))
        : 0;
    if ($foreignAppliedId > 0) {
        $applications[] = $foreignAppliedId;
    }
    $statusOk = false;
    $statusDenied = false;
    $foreignHidden = false;
    if ($appliedId > 0 && $adminId > 0) {
        ApplicationService::setStatus($appliedId, ApplicationTable::STATUS_INVITED, $adminId);
        $invited = ApplicationTable::getById($appliedId)->fetch();
        $back = false;
        try {
            ApplicationService::setStatus($appliedId, ApplicationTable::STATUS_NEW, $adminId);
        } catch (VacanciesException $exception) {
            $back = $exception->error === 'bad_transition';
        }
        $statusOk = is_array($invited)
            && (string) ($invited['STATUS'] ?? '') === ApplicationTable::STATUS_INVITED
            && $back;
        try {
            ApplicationService::setStatus($appliedId, ApplicationTable::STATUS_VIEWED, $outsiderId);
        } catch (VacanciesException $exception) {
            $statusDenied = $exception->error === 'access_denied';
        }
        try {
            ApplicationService::setStatus($foreignAppliedId, ApplicationTable::STATUS_VIEWED, $hrId);
        } catch (VacanciesException $exception) {
            $foreignHidden = $exception->error === 'not_found';
        }
    }
    $check('status transitions', $statusOk && $statusDenied && $foreignHidden);

    $viewSource = $foreignAppliedId > 0 ? ApplicationTable::getById($foreignAppliedId)->fetch() : false;
    if (is_array($viewSource) && $adminId > 0) {
        ApplicationService::markViewed($foreignAppliedId, $adminId);
        ApplicationService::setStatus($foreignAppliedId, ApplicationTable::STATUS_INVITED, $adminId);
        ApplicationService::markViewed($foreignAppliedId, $adminId);
        $viewed = ApplicationTable::getById($foreignAppliedId)->fetch();
        $check(
            'mark viewed',
            is_array($viewed)
            && (string) ($viewed['STATUS'] ?? '') === ApplicationTable::STATUS_INVITED
            && ($viewed['VIEWED_AT'] ?? null) instanceof DateTime
        );
    } else {
        $check('mark viewed', false);
    }

    $deleteDenied = false;
    try {
        ApplicationService::delete($appliedId, $hrId);
    } catch (VacanciesException $exception) {
        $deleteDenied = $exception->error === 'access_denied';
    }
    $deleted = false;
    if ($adminId > 0 && $appliedId > 0) {
        ApplicationService::delete($appliedId, $adminId);
        $deleted = ApplicationTable::getById($appliedId)->fetch() === false
            && FileTable::getById($resumeFileId)->fetch() === false;
        $applications = array_values(array_filter($applications, static fn (int $item): bool => $item !== $appliedId));
        $fileIds = array_values(array_filter($fileIds, static fn (int $item): bool => $item !== $resumeFileId));
    }
    $check('delete', $deleteDenied && $deleted);

    $GLOBALS['USER'] = new \CUser();
    $hrSeesOwn = false;
    $adminSeesAll = false;
    if ($foreignAppliedId > 0 && $GLOBALS['USER']->Authorize($hrId)) {
        $own = AdminQuery::page([], ['CREATED_AT' => 'DESC'], 0, 50);
        $seenForeign = false;
        foreach ($own['rows'] as $ownRow) {
            if ((int) ($ownRow['ID'] ?? 0) === $foreignAppliedId) {
                $seenForeign = true;
            }
        }
        $named = AdminQuery::page(['q' => 'Соискатель', 'status' => ApplicationTable::STATUS_INVITED, 'vacancyId' => $foreignVacancyId, 'dateFrom' => date('Y-m-d'), 'dateTo' => date('Y-m-d')], ['SNAP_FULL_NAME' => 'ASC', 'NO_SUCH' => 'ASC'], 0, 20);
        $hrSeesOwn = $seenForeign === false && (int) $named['total'] === 0;
        $GLOBALS['USER']->Logout();
    }
    if ($adminId > 0 && $foreignAppliedId > 0) {
        $GLOBALS['USER'] = new \CUser();
        if ($GLOBALS['USER']->Authorize($adminId)) {
            $all = AdminQuery::page(['vacancyId' => $foreignVacancyId], [], 0, 20);
            $adminSeesAll = (int) $all['total'] >= 1;
            $GLOBALS['USER']->Logout();
        }
    }
    $check('admin query', $hrSeesOwn && $adminSeesAll);

    $subtitleOk = false;
    $subtitleDenied = false;
    if ($adminId > 0) {
        Settings::setSubtitle('  <b>Команда</b>  ', $adminId);
        $subtitleOk = Settings::subtitle() === 'Команда';
        $tooLong = false;
        try {
            Settings::setSubtitle(str_repeat('я', 301), $adminId);
        } catch (VacanciesException $exception) {
            $tooLong = $exception->error === 'subtitle_too_long';
        }
        $subtitleOk = $subtitleOk && $tooLong && Settings::subtitle() === 'Команда';
        try {
            Settings::setSubtitle('чужой', $hrId);
        } catch (VacanciesException $exception) {
            $subtitleDenied = $exception->error === 'access_denied';
        }
        Option::delete(Settings::MODULE_ID, ['name' => 'subtitle']);
    }
    $check('settings', $subtitleOk && $subtitleDenied);

    $menuOf = static function (int $userId): array {
        $GLOBALS['USER'] = new \CUser();
        if ($userId < 1 || !$GLOBALS['USER']->Authorize($userId)) {
            return [];
        }
        $global = [];
        $module = [];
        VacanciesAdminEvents::onBuildGlobalMenu($global, $module);
        $GLOBALS['USER']->Logout();

        return $module;
    };
    $menuHasSettings = static function (array $module): bool {
        foreach ($module as $item) {
            if (($item['items_id'] ?? '') !== 'menu_belveb_vacancies') {
                continue;
            }
            foreach ($item['items'] as $child) {
                if (str_contains((string) ($child['url'] ?? ''), 'belveb_vacancies_settings.php')) {
                    return true;
                }
            }
        }

        return false;
    };
    $menuHasSection = static function (array $module): bool {
        foreach ($module as $item) {
            if (($item['items_id'] ?? '') === 'menu_belveb_vacancies') {
                return true;
            }
        }

        return false;
    };
    $check(
        'menu',
        $menuHasSection($menuOf($hrId))
        && $menuHasSettings($menuOf($hrId)) === false
        && $adminId > 0
        && $menuHasSettings($menuOf($adminId))
        && $menuHasSection($menuOf($outsiderId)) === false
    );

    $check(
        'access hr',
        Access::canManage($hrId)
        && Access::canDelete($hrId) === false
        && Access::canEditSettings($hrId) === false
        && Access::scopeUserId($hrId) === $hrId
    );
    $check(
        'access outsider',
        Access::canManage($outsiderId) === false
        && Access::canDelete($outsiderId) === false
        && Access::canEditSettings($outsiderId) === false
        && Access::scopeUserId($outsiderId) === $outsiderId
    );
    $foreignId = (int) $element->Add([
        'IBLOCK_ID' => $vacancyIblock,
        'NAME' => 'Чужая вакансия',
        'ACTIVE' => 'Y',
        'IBLOCK_SECTION_ID' => $centralId,
        'PROPERTY_VALUES' => [
            'DEPARTMENT' => $departmentId,
            'CITY' => 'Гомель',
            'DATE' => date('d.m.Y'),
            'RESPONSIBLE' => $outsiderId,
            'RESPONSE_EMAIL' => 'foreign@example.com',
            'TASKS' => ['VALUE' => ['TEXT' => '<p>Задачи</p>', 'TYPE' => 'HTML']],
            'REQUIREMENTS' => ['VALUE' => ['TEXT' => '<p>Требования</p>', 'TYPE' => 'HTML']],
        ],
    ]);
    if ($foreignId < 1) {
        throw new RuntimeException((string) $element->LAST_ERROR);
    }
    $vacancies[] = $foreignId;
    $GLOBALS['USER'] = new \CUser();
    $hrAuthorized = $GLOBALS['USER']->Authorize($hrId);
    $hrFilter = ['IBLOCK_ID' => $vacancyIblock];
    VacancyEvents::restrictAdminList($hrFilter);
    $departmentFilter = ['IBLOCK_ID' => $departmentIblock];
    VacancyEvents::restrictAdminList($departmentFilter);
    $ownedId = (int) $element->Add([
        'IBLOCK_ID' => $vacancyIblock,
        'NAME' => 'Своя вакансия',
        'ACTIVE' => 'Y',
        'IBLOCK_SECTION_ID' => $centralId,
        'PROPERTY_VALUES' => [
            'DEPARTMENT' => $departmentId,
            'CITY' => 'Гомель',
            'DATE' => date('d.m.Y'),
            'RESPONSIBLE' => $outsiderId,
            'RESPONSE_EMAIL' => 'own@example.com',
            'TASKS' => ['VALUE' => ['TEXT' => '<p>Задачи</p>', 'TYPE' => 'HTML']],
            'REQUIREMENTS' => ['VALUE' => ['TEXT' => '<p>Требования</p>', 'TYPE' => 'HTML']],
        ],
    ]);
    if ($ownedId < 1) {
        throw new RuntimeException((string) $element->LAST_ERROR);
    }
    $vacancies[] = $ownedId;
    $resetException();
    $foreignSaved = $element->Update($foreignId, ['NAME' => 'Чужая правка']);
    $check(
        'hr scope',
        $hrAuthorized
        && (int) ($hrFilter['PROPERTY_RESPONSIBLE'] ?? 0) === $hrId
        && !array_key_exists('PROPERTY_RESPONSIBLE', $departmentFilter)
        && VacancyEvents::responsibleUserId($ownedId) === $hrId
        && VacancyAdminEvents::shouldRedirect('iblock_list_admin.php', $vacancyIblock, 0)
        && VacancyAdminEvents::shouldRedirect('iblock_element_admin.php', $vacancyIblock, 0)
        && VacancyAdminEvents::shouldRedirect('iblock_list_admin.php', $departmentIblock, 0) === false
        && VacancyAdminEvents::shouldRedirect('iblock_element_edit.php', $vacancyIblock, 0) === false
        && VacancyAdminEvents::shouldRedirect('iblock_element_edit.php', $vacancyIblock, $vacancyId) === false
        && VacancyAdminEvents::shouldRedirect('iblock_element_edit.php', $vacancyIblock, $foreignId)
        && $foreignSaved === false
        && str_contains($exceptionText(), (new VacanciesException('access_denied'))->getMessage())
    );

    $serviceId = Iblocks::sectionId(Iblocks::SECTION_SERVICE);
    $readerCity = 'Самотестск';
    $searchNeedle = 'квантовыйсамотест';
    $readerIds = [];
    $managerialId = 0;
    $searchId = 0;
    $dirtyId = 0;
    if ($serviceId !== null && is_array($enum)) {
        for ($i = 0; $i < 9; $i++) {
            $props = [
                'DEPARTMENT' => $departmentId,
                'CITY' => $readerCity,
                'LOCATION' => 'ул. Тестовая, ' . ($i + 1),
                'DATE' => date('d.m.Y', strtotime('-' . $i . ' days') ?: time()),
                'RESPONSIBLE' => $hrId,
                'RESPONSE_EMAIL' => 'reader@example.com',
                'TASKS' => ['VALUE' => ['TEXT' => '<p>Задачи</p>', 'TYPE' => 'HTML']],
                'REQUIREMENTS' => ['VALUE' => ['TEXT' => '<p>Требования</p>', 'TYPE' => 'HTML']],
            ];
            if ($i === 0 && $staffId > 0) {
                $props['REQUIREMENTS'] = ['VALUE' => ['TEXT' => '<p>Нужен ' . $searchNeedle . '</p>', 'TYPE' => 'HTML']];
            }
            if ($i === 1) {
                $props['IS_MANAGERIAL'] = (int) $enum['ID'];
            }
            if ($i === 2) {
                $props['TASKS'] = ['VALUE' => ['TEXT' => '<script>alert(1)</script><p onclick="x()">чисто</p>', 'TYPE' => 'HTML']];
            }
            $id = (int) $element->Add([
                'IBLOCK_ID' => $vacancyIblock,
                'NAME' => sprintf('Самотест %02d вакансия', 9 - $i),
                'ACTIVE' => 'Y',
                'IBLOCK_SECTION_ID' => $serviceId,
                'PROPERTY_VALUES' => $props,
            ]);
            if ($id < 1) {
                throw new RuntimeException((string) $element->LAST_ERROR);
            }
            $vacancies[] = $id;
            $readerIds[] = $id;
            if ($i === 0) {
                $searchId = $id;
            }
            if ($i === 1) {
                $managerialId = $id;
            }
            if ($i === 2) {
                $dirtyId = $id;
            }
        }
        $inactiveReader = (int) $element->Add([
            'IBLOCK_ID' => $vacancyIblock,
            'NAME' => 'Самотест снятая',
            'ACTIVE' => 'N',
            'IBLOCK_SECTION_ID' => $serviceId,
            'PROPERTY_VALUES' => [
                'DEPARTMENT' => $departmentId,
                'CITY' => $readerCity,
                'DATE' => date('d.m.Y'),
                'RESPONSIBLE' => $hrId,
                'RESPONSE_EMAIL' => 'reader@example.com',
                'TASKS' => ['VALUE' => ['TEXT' => '<p>Задачи</p>', 'TYPE' => 'HTML']],
                'REQUIREMENTS' => ['VALUE' => ['TEXT' => '<p>Требования</p>', 'TYPE' => 'HTML']],
            ],
        ]);
        if ($inactiveReader < 1) {
            throw new RuntimeException((string) $element->LAST_ERROR);
        }
        $vacancies[] = $inactiveReader;
        VacancyReader::clearCache();
        $lastId = $readerIds[8] ?? 0;
        $tabService = VacancyReader::page(VacancyFilter::fromRequest([
            'tab' => Iblocks::SECTION_SERVICE,
            'city' => $readerCity,
        ]));
        $inactiveVisible = false;
        foreach ($tabService['items'] as $item) {
            if ((int) $item['id'] === $inactiveReader) {
                $inactiveVisible = true;
            }
        }
        $oldPage = VacancyReader::page(VacancyFilter::fromRequest([
            'tab' => Iblocks::SECTION_SERVICE,
            'city' => $readerCity,
            'sort' => VacancyFilter::SORT_OLD,
        ]));
        $check(
            'reader tab city',
            (int) $tabService['total'] === 9
            && (int) $tabService['pages'] === 2
            && count($tabService['items']) === VacancyReader::PAGE_SIZE
            && $inactiveVisible === false
            && in_array($readerCity, $tabService['options']['cities'], true)
            && (int) ($tabService['items'][0]['id'] ?? 0) === $searchId
            && (int) ($oldPage['items'][0]['id'] ?? 0) === $lastId
        );
        $page2 = VacancyReader::page(VacancyFilter::fromRequest([
            'tab' => Iblocks::SECTION_SERVICE,
            'city' => $readerCity,
            'page' => 99,
        ]));
        $located = VacancyReader::locate(VacancyFilter::fromRequest([
            'tab' => Iblocks::SECTION_SERVICE,
            'city' => $readerCity,
        ]), $lastId);
        $fromEmail = VacancyReader::locateCard(VacancyFilter::fromRequest([
            'tab' => Iblocks::SECTION_CENTRAL,
            'city' => $readerCity,
        ]), $lastId);
        $check(
            'reader pager locate',
            (int) $page2['page'] === 2
            && count($page2['items']) === 1
            && $located === 2
            && $fromEmail instanceof VacancyFilter
            && $fromEmail->tab === Iblocks::SECTION_SERVICE
            && $fromEmail->page === 2
        );
        $managerPage = VacancyReader::page(VacancyFilter::fromRequest([
            'tab' => Iblocks::SECTION_SERVICE,
            'city' => $readerCity,
            'manager' => 1,
        ]));
        $searchPage = VacancyReader::page(VacancyFilter::fromRequest([
            'tab' => Iblocks::SECTION_SERVICE,
            'city' => $readerCity,
            'q' => mb_strtoupper($searchNeedle),
        ]));
        $check(
            'reader search managerial',
            (int) $managerPage['total'] === 1
            && (int) ($managerPage['items'][0]['id'] ?? 0) === $managerialId
            && (int) $searchPage['total'] === 1
            && (int) ($searchPage['items'][0]['id'] ?? 0) === $searchId
        );
        $namePage = VacancyReader::page(VacancyFilter::fromRequest([
            'tab' => Iblocks::SECTION_SERVICE,
            'city' => $readerCity,
            'sort' => VacancyFilter::SORT_NAME,
        ]));
        $names = array_map(static fn (array $item): string => (string) $item['name'], $namePage['items']);
        $sorted = $names;
        sort($sorted, SORT_STRING);
        $dirtyCard = null;
        $pageAll = $tabService['items'];
        foreach (array_merge($pageAll, $page2['items']) as $item) {
            if ((int) $item['id'] === $dirtyId) {
                $dirtyCard = $item;
            }
        }
        $html = '';
        if (is_array($dirtyCard)) {
            foreach ($dirtyCard['blocks'] as $block) {
                if ($block['code'] === 'tasks') {
                    $html = (string) $block['html'];
                }
            }
        }
        $keysOk = true;
        if (is_array($dirtyCard)) {
            foreach (array_keys($dirtyCard) as $key) {
                if (!in_array($key, VacancyCard::KEYS, true)) {
                    $keysOk = false;
                }
            }
        }
        $check(
            'reader card sanitize',
            $names === $sorted
            && is_array($dirtyCard)
            && $keysOk
            && !str_contains($html, '<script')
            && !str_contains($html, 'onclick')
            && str_contains($html, 'чисто')
        );
        if ($staffId > 0 && $searchId > 0) {
            VacancyReader::clearCache();
            $readerAppliedId = ApplicationService::submit(new ApplicationInput($searchId, $staffId, '', null, true));
            if ($readerAppliedId > 0) {
                $applications[] = $readerAppliedId;
            }
            $after = VacancyReader::page(VacancyFilter::fromRequest([
                'tab' => Iblocks::SECTION_SERVICE,
                'city' => $readerCity,
                'q' => $searchNeedle,
            ]));
            $ids = [];
            foreach ($after['items'] as $item) {
                $ids[] = (int) $item['id'];
            }
            $applied = ApplicationService::appliedIds($staffId, $ids);
            $other = ApplicationService::appliedIds($hrId, $ids);
            $check(
                'reader applied',
                in_array($searchId, $applied, true)
                && !in_array($searchId, $other, true)
            );
        }
        $rename = 'Самотест переименована';
        $element->Update($searchId, ['NAME' => $rename]);
        $renamed = VacancyReader::page(VacancyFilter::fromRequest([
            'tab' => Iblocks::SECTION_SERVICE,
            'city' => $readerCity,
            'q' => $searchNeedle,
        ]));
        $check(
            'reader cache',
            (string) ($renamed['items'][0]['name'] ?? '') === $rename
        );
        $oldSubtitle = Settings::subtitle();
        if ($adminId > 0) {
            Settings::setSubtitle('Подзаголовок самотеста', $adminId);
            $check('settings subtitle', Settings::subtitle() === 'Подзаголовок самотеста');
            Settings::setSubtitle($oldSubtitle, $adminId);
        }
    }

    $GLOBALS['USER']->Logout();
} catch (\Throwable $exception) {
    $check('mutation ' . $exception->getMessage(), false);
} finally {
    if (is_object($GLOBALS['USER'] ?? null) && method_exists($GLOBALS['USER'], 'Logout')) {
        $GLOBALS['USER']->Logout();
    }
    foreach ($fileIds as $id) {
        Files::delete($id);
    }
    foreach ($applications as $id) {
        try {
            ApplicationTable::delete($id);
        } catch (\Throwable) {
        }
    }
    foreach ($vacancies as $id) {
        \CIBlockElement::Delete($id);
    }
    foreach ($departments as $id) {
        \CIBlockElement::Delete($id);
    }
    foreach ($sections as $id) {
        \CIBlockSection::Delete($id);
    }
    foreach ($users as $id) {
        \CUser::Delete($id);
    }
    foreach ($paths as $path) {
        if (is_file($path)) {
            unlink($path);
        }
    }
    try {
        $connection->rollbackTransaction();
    } catch (\Throwable) {
    }
    foreach ($fileIds as $id) {
        Files::delete($id);
    }
    foreach ($applications as $id) {
        try {
            ApplicationTable::delete($id);
        } catch (\Throwable) {
        }
    }
    foreach ($vacancies as $id) {
        \CIBlockElement::Delete($id);
    }
    foreach ($departments as $id) {
        \CIBlockElement::Delete($id);
    }
    foreach ($sections as $id) {
        \CIBlockSection::Delete($id);
    }
    foreach ($users as $id) {
        \CUser::Delete($id);
    }
}

echo ($failed ? 'FAIL' : 'ok') . PHP_EOL;
exit($failed ? 1 : 0);
