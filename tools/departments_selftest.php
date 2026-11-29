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

use Belveb\Departments\Access;
use Belveb\Departments\Catalog;
use Belveb\Departments\Employees;
use Belveb\Departments\Install;
use Belveb\Departments\Reader;
use Belveb\Vacancies\Departments;
use Bitrix\Main\Loader;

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

require_once dirname(__DIR__) . '/components/belveb/departments.home/class.php';
$check('staff 0', DepartmentsHomeComponent::staffLabel(0) === '0 сотрудников');
$check('staff 1', DepartmentsHomeComponent::staffLabel(1) === '1 сотрудник');
$check('staff 2', DepartmentsHomeComponent::staffLabel(2) === '2 сотрудника');
$check('staff 4', DepartmentsHomeComponent::staffLabel(4) === '4 сотрудника');
$check('staff 5', DepartmentsHomeComponent::staffLabel(5) === '5 сотрудников');
$check('staff 11', DepartmentsHomeComponent::staffLabel(11) === '11 сотрудников');
$check('staff 21', DepartmentsHomeComponent::staffLabel(21) === '21 сотрудник');

$iblockId = Catalog::iblockId();
$check('iblock id', $iblockId !== null && defined('BELVEB_DEPARTMENTS_IBLOCK_ID') && $iblockId === (int) constant('BELVEB_DEPARTMENTS_IBLOCK_ID'));
if ($iblockId === null) {
    exit(1);
}
if (!Loader::includeModule('iblock')) {
    fwrite(STDERR, "Module iblock is required\n");
    exit(1);
}

$documentsBefore = '';
$documentsType = '';
$propertyRows = \CIBlockProperty::GetList(['SORT' => 'ASC'], ['IBLOCK_ID' => $iblockId]);
while ($property = $propertyRows->Fetch()) {
    if ((string) ($property['CODE'] ?? '') === 'DOCUMENTS') {
        $documentsBefore = (string) ($property['MULTIPLE'] ?? '');
        $documentsType = (string) ($property['FILE_TYPE'] ?? '');
    }
}

$snapshot = static function (int $id): array {
    $row = \CIBlockProperty::GetList([], [
        'IBLOCK_ID' => $id,
        'CODE' => 'HEAD',
    ])->Fetch();
    if (!is_array($row)) {
        return [];
    }

    return [
        'ID' => (string) ($row['ID'] ?? ''),
        'NAME' => (string) ($row['NAME'] ?? ''),
        'MULTIPLE' => (string) ($row['MULTIPLE'] ?? ''),
        'USER_TYPE' => (string) ($row['USER_TYPE'] ?? ''),
        'PROPERTY_TYPE' => (string) ($row['PROPERTY_TYPE'] ?? ''),
        'IS_REQUIRED' => (string) ($row['IS_REQUIRED'] ?? ''),
        'ACTIVE' => (string) ($row['ACTIVE'] ?? ''),
        'TIMESTAMP_X' => (string) ($row['TIMESTAMP_X'] ?? ''),
    ];
};

try {
    $first = Install::ensureHead();
} catch (RuntimeException $exception) {
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
}
$afterFirst = $snapshot($iblockId);
$second = Install::ensureHead();
$afterSecond = $snapshot($iblockId);

$check('head id', $first['id'] > 0 && $first['id'] === $second['id']);
$check('head second run is a no-op', $second['created'] === false && $afterFirst === $afterSecond && $afterSecond !== []);
$check('head is a multiple user link', in_array($afterSecond['USER_TYPE'], ['employee', 'UserID'], true)
    && $afterSecond['MULTIPLE'] === 'Y'
    && $afterSecond['IS_REQUIRED'] === 'N'
    && $afterSecond['PROPERTY_TYPE'] === 'S');
echo 'head id=' . $first['id'] . ' type=' . $afterSecond['USER_TYPE'] . ' created=' . ($first['created'] ? 'yes' : 'no') . PHP_EOL;

$documentsAfter = '';
$propertyRows = \CIBlockProperty::GetList([], ['IBLOCK_ID' => $iblockId, 'CODE' => 'DOCUMENTS']);
$documents = $propertyRows->Fetch();
if (is_array($documents)) {
    $documentsAfter = (string) ($documents['MULTIPLE'] ?? '');
}
$check('documents stay multiple', $documentsBefore === 'Y' && $documentsAfter === 'Y');
echo 'documents file_type=' . $documentsType . PHP_EOL;

$groups = Catalog::groups();
$sectionCodes = [];
foreach ($groups as $group) {
    $sectionCodes[] = $group['sectionCode'];
    echo 'group ' . $group['code'] . ' count=' . $group['count'] . PHP_EOL;
}
$freelance = null;
foreach ($groups as $group) {
    if ($group['code'] === 'freelance') {
        $freelance = $group;
    }
}
$freelanceName = 'Внештатные сотрудники';
if (is_array($freelance)) {
    $section = \CIBlockSection::GetList(
        [],
        ['IBLOCK_ID' => $iblockId, '=ID' => (int) $freelance['sectionId'], 'CHECK_PERMISSIONS' => 'N'],
        false,
        ['NAME']
    )->Fetch();
    $stored = is_array($section) ? trim((string) ($section['NAME'] ?? '')) : '';
    if ($stored !== '') {
        $freelanceName = $stored;
    }
}
$check(
    'freelance group',
    is_array($freelance) && $freelance['chip'] === $freelanceName && $freelance['title'] === $freelanceName
);
$check('empty leadership section stays hidden', !in_array('rukovodstvo-banka', $sectionCodes, true));
$tree = Catalog::tree(null);
$treeCodes = array_column($tree, 'code');
$check('tree keeps an empty freelance group', in_array('freelance', $treeCodes, true));

$prevSort = -1;
$elementsSorted = true;
foreach (Catalog::plain() as $row) {
    if ($row['sort'] < $prevSort) {
        $elementsSorted = false;
        break;
    }
    $prevSort = $row['sort'];
}
$check('elements follow SORT ASC', $elementsSorted && Catalog::plain() !== []);

$sectionOrder = [];
$sectionResult = \CIBlockSection::GetList(
    ['SORT' => 'ASC', 'ID' => 'ASC'],
    ['IBLOCK_ID' => $iblockId, 'ACTIVE' => 'Y', 'CHECK_PERMISSIONS' => 'N'],
    false,
    ['ID']
);
while ($row = $sectionResult->Fetch()) {
    $sectionOrder[] = (int) $row['ID'];
}
$cursor = -1;
$sectionsSorted = $groups !== [];
foreach ($groups as $group) {
    $pos = array_search((int) $group['sectionId'], $sectionOrder, true);
    if ($pos === false || $pos < $cursor) {
        $sectionsSorted = false;
        break;
    }
    $cursor = $pos;
}
$check('sections follow SORT ASC', $sectionsSorted);

$ours = [];
foreach (Catalog::plain() as $row) {
    $ours[] = $row['id'];
}
$theirs = [];
foreach (Departments::all() as $row) {
    $theirs[] = $row['id'];
}
sort($ours);
sort($theirs);
$check('same ids as vacancy departments', $ours === $theirs && $ours !== []);

$listed = Catalog::list(null, null);
$sample = $listed[0] ?? null;
$check('sample element', is_array($sample));
if (is_array($sample)) {
    $byId = Reader::item((string) $sample['id']);
    $check('item by id', is_array($byId) && (int) $byId['id'] === $sample['id'] && is_string($byId['descriptionHtml']));
    if (is_array($byId) && $byId['code'] !== '') {
        $byCode = Reader::item((string) $byId['code']);
        $check('item by code', is_array($byCode) && (int) $byCode['id'] === $sample['id']);
        $check('detail url', is_string($byId['url']) && str_starts_with($byId['url'], '/departments/'));
        $routed = Catalog::find((string) $sample['id']);
        if (is_array($routed)) {
            $sectionPart = $routed['sectionCode'] !== '' ? (string) $routed['sectionCode'] : 's' . (int) $routed['sectionId'];
            $codePart = $routed['code'] !== '' ? (string) $routed['code'] : (string) $routed['id'];
            $check(
                'detail url parts',
                str_contains((string) $byId['url'], '/' . rawurlencode($sectionPart) . '/' . rawurlencode($codePart) . '/')
            );
        }
    }
    $found = false;
    foreach (Catalog::list(null, $sample['name']) as $row) {
        if ($row['id'] === $sample['id'] && $row['head'] !== '' && str_starts_with($row['url'], '/departments/')) {
            $found = true;
        }
    }
    $check('search by name', $found);
    $cards = Employees::byDepartment($sample['id']);
    $heads = Employees::heads($sample['id']);
    $check('employees readable', is_array($cards) && count($cards) === Employees::count($sample['id']) && is_array($heads));
    echo 'employees=' . count($cards) . ' heads=' . count($heads) . PHP_EOL;
    if ($cards !== []) {
        $check('employee card fields', array_keys($cards[0]) === [
            'id',
            'name',
            'position',
            'department',
            'phone',
            'tel',
            'email',
            'mailto',
            'avatar',
            'directoryUrl',
        ]);
    }
}

$check('empty key', Reader::item('') === null);
$check('zero key', Reader::item('0') === null);

$inactiveId = 0;
$emptyCodeId = 0;
$scan = \CIBlockElement::GetList(
    ['ID' => 'ASC'],
    ['IBLOCK_ID' => $iblockId, 'CHECK_PERMISSIONS' => 'N'],
    false,
    false,
    ['ID', 'CODE', 'ACTIVE']
);
while ($row = $scan->Fetch()) {
    if ($inactiveId === 0 && (string) ($row['ACTIVE'] ?? '') !== 'Y') {
        $inactiveId = (int) $row['ID'];
    }
    if ($emptyCodeId === 0 && (string) ($row['ACTIVE'] ?? '') === 'Y' && trim((string) ($row['CODE'] ?? '')) === '') {
        $emptyCodeId = (int) $row['ID'];
    }
}
if ($inactiveId > 0) {
    $check('inactive element', Reader::item((string) $inactiveId) === null);
} else {
    $skip('inactive element', 'none');
}
if ($emptyCodeId > 0) {
    $emptyItem = Reader::item((string) $emptyCodeId);
    $check('empty code uses id in the url', is_array($emptyItem) && str_contains((string) $emptyItem['url'], '/' . $emptyCodeId . '/'));
} else {
    $skip('empty code', 'none');
}

$foreign = \CIBlockElement::GetList(
    ['ID' => 'ASC'],
    ['!IBLOCK_ID' => $iblockId, 'CHECK_PERMISSIONS' => 'N'],
    false,
    ['nTopCount' => 1],
    ['ID']
)->Fetch();
$foreignId = is_array($foreign) ? (int) ($foreign['ID'] ?? 0) : 0;
if ($foreignId > 0) {
    $check('foreign iblock', Reader::item((string) $foreignId) === null);
} else {
    $skip('foreign iblock', 'no other element');
}

$check('guest cannot view', Access::canView(0) === false && Access::canView(null) === false);
$check('guest cannot download', Access::canDownload(1, 0) === false);
$check('unknown file stays closed', Access::canDownload(2147483646, 1) === false);

$stats = Employees::stats();
echo 'filled=' . $stats['filled'] . ' invalid=' . $stats['invalid'] . PHP_EOL;

$field = \CUserTypeEntity::GetList([], ['ENTITY_ID' => 'USER', 'FIELD_NAME' => 'UF_DEPARTMENT'])->Fetch();
$multiple = is_array($field) ? (string) ($field['MULTIPLE'] ?? '') : '';
$settings = is_array($field) ? ($field['SETTINGS'] ?? []) : [];
if (is_string($settings)) {
    $decoded = unserialize($settings, ['allowed_classes' => false]);
    $settings = is_array($decoded) ? $decoded : [];
}
$linkedIblock = is_array($settings) ? (int) ($settings['IBLOCK_ID'] ?? 0) : 0;
echo 'uf_department=' . (is_array($field) ? 'yes' : 'no') . ' multiple=' . $multiple . ' iblock=' . $linkedIblock . PHP_EOL;
$check('UF_DEPARTMENT exists', is_array($field));

$userFields = \CUserTypeEntity::GetList(['FIELD_NAME' => 'ASC'], ['ENTITY_ID' => 'USER']);
while ($userField = $userFields->Fetch()) {
    $name = (string) ($userField['FIELD_NAME'] ?? '');
    if ($name !== '') {
        echo 'uf ' . $name . PHP_EOL;
    }
}

exit($failed ? 1 : 0);
