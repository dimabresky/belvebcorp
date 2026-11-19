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

use Belveb\AwardCategoriesIblockInstaller;
use Belveb\AwardCategoriesSeeder;
use Belveb\Awards\Access;
use Belveb\Awards\AwardsException;
use Belveb\Awards\AwardTable;
use Belveb\Awards\Categories;
use Belveb\Awards\Employee;
use Belveb\Awards\Files;
use Belveb\Awards\Visibility;
use Belveb\AwardsInstaller;
use Bitrix\Main\Application;
use Bitrix\Main\FileTable;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\ORM\Query\Filter\ConditionTree;
use Bitrix\Main\Type\Date;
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

$iblockId = Categories::iblockId();
$check('iblock exists', $iblockId !== null);
if ($iblockId === null) {
    exit(1);
}

$properties = [];
$propertyRows = \CIBlockProperty::GetList(['SORT' => 'ASC'], ['IBLOCK_ID' => $iblockId]);
while ($property = $propertyRows->Fetch()) {
    $code = (string) $property['CODE'];
    if ($code !== '') {
        $properties[$code] = (string) $property['PROPERTY_TYPE'];
    }
}
$check('properties', $properties === [
    'LABEL_TITLE' => 'S',
    'LABEL_IMG' => 'F',
    'BANNER_IMG' => 'F',
    'BANNER_TITLE' => 'S',
    'BANNER_TIZER' => 'S',
]);

$iblock = \CIBlock::GetList([], ['ID' => $iblockId, 'CHECK_PERMISSIONS' => 'N'])->Fetch();
$check('list mode', is_array($iblock) && (string) ($iblock['LIST_MODE'] ?? '') === 'C');

$again = (new AwardCategoriesIblockInstaller())->install();
$seed = (new AwardCategoriesSeeder())->seed();
$check('installer rerun', $again['created'] === false);
$check('seeder rerun', $seed['created'] === 0 && $seed['skipped'] === 4);

$codes = array_column(Categories::all(), 'code');
$check('categories sorted', $codes === ['honor_board', 'honor_diploma', 'gratitude', 'best_project']);
$board = Categories::byCode('honor_board');
$check('honor board', is_array($board) && $board['name'] === 'Доска почёта');
$check(
    'badge',
    is_array($board)
    && Categories::badge($board, null) === (string) $board['labelTitle']
    && (string) $board['labelTitle'] !== ''
    && Categories::badge($board, ' Свой текст ') === 'Свой текст'
);
$check('access groups', Access::GROUPS === [] && Access::canManage(0) === false && Access::canDelete(0) === false);

$check('table ready', AwardsInstaller::tableReady());
$tables = (new AwardsInstaller())->install();
$check('table rerun', $tables['created'] === []);
$connection = Application::getConnection();
$helper = $connection->getSqlHelper();
$quoted = $helper->quote(AwardTable::getTableName());
$indexes = ['ix_belveb_award_public', 'ix_belveb_award_user', 'ix_belveb_award_batch', 'ux_belveb_award_once'];
$indexOk = true;
foreach ($indexes as $name) {
    $found = $connection->query(
        'SHOW INDEX FROM ' . $quoted . " WHERE Key_name = '" . $helper->forSql($name) . "'"
    )->fetch();
    if (!is_array($found)) {
        $indexOk = false;
    }
}
$check('indexes', $indexOk);

$staff = UserTable::getList([
    'filter' => ['=ACTIVE' => 'Y'],
    'select' => ['ID'],
    'limit' => 1,
])->fetch();
$check('employee for snapshot', is_array($staff));
if (is_array($staff)) {
    $snap = Employee::snapshot((int) $staff['ID']);
    $check('snapshot name', $snap['SNAP_FULL_NAME'] !== '');
}
try {
    Employee::snapshot(0);
    $check('snapshot zero', false);
} catch (AwardsException) {
    $check('snapshot zero', true);
}

$elements = [];
$users = [];
$awards = [];
$files = [];

$makeUser = static function (string $last, string $first) use (&$users): int {
    $login = 'awards.selftest.' . bin2hex(random_bytes(4));
    $user = new \CUser();
    $id = (int) $user->Add([
        'LOGIN' => $login,
        'EMAIL' => $login . '@example.com',
        'PASSWORD' => 'AwardsSelftest1!',
        'CONFIRM_PASSWORD' => 'AwardsSelftest1!',
        'ACTIVE' => 'Y',
        'NAME' => $first,
        'LAST_NAME' => $last,
        'WORK_POSITION' => 'Специалист',
        'WORK_DEPARTMENT' => 'Отдел',
    ]);
    if ($id < 1) {
        throw new RuntimeException((string) $user->LAST_ERROR);
    }
    $users[] = $id;

    return $id;
};

$makeCategory = static function (string $name) use ($iblockId, &$elements): int {
    $code = 'selftest_' . bin2hex(random_bytes(4));
    $element = new \CIBlockElement();
    $id = (int) $element->Add([
        'IBLOCK_ID' => $iblockId,
        'NAME' => $name,
        'CODE' => $code,
        'XML_ID' => 'award-' . $code,
        'ACTIVE' => 'Y',
        'SORT' => 900,
        'PREVIEW_TEXT_TYPE' => 'text',
        'DETAIL_TEXT_TYPE' => 'text',
        'PROPERTY_VALUES' => ['LABEL_TITLE' => 'Тест'],
    ]);
    if ($id < 1) {
        throw new RuntimeException((string) $element->LAST_ERROR);
    }
    $elements[] = $id;

    return $id;
};

$addAward = static function (int $typeId, int $userId, string $name, string $status, Date $date) use (&$awards): int {
    $result = AwardTable::add([
        'TYPE_ID' => $typeId,
        'USER_ID' => $userId,
        'AWARDED_AT' => $date,
        'AWARD_YEAR' => (int) $date->format('Y'),
        'STATUS' => $status,
        'SNAP_FULL_NAME' => $name,
        'CREATED_AT' => new DateTime(),
    ]);
    if (!$result->isSuccess()) {
        throw new RuntimeException(implode('; ', $result->getErrorMessages()));
    }
    $id = (int) $result->getId();
    $awards[] = $id;

    return $id;
};

$seen = static function (ConditionTree $filter, int $awardId): bool {
    $row = AwardTable::query()
        ->where($filter)
        ->where('ID', $awardId)
        ->setSelect(['ID'])
        ->setLimit(1)
        ->exec()
        ->fetch();

    return is_array($row);
};

$connection->startTransaction();
try {
    $tempId = $makeCategory('Временная награда');
    Categories::all(false);
    $element = new \CIBlockElement();
    if (!$element->Update($tempId, ['NAME' => 'Временная награда 2'])) {
        throw new RuntimeException((string) $element->LAST_ERROR);
    }
    $renamed = false;
    foreach (Categories::all(false) as $row) {
        if ($row['id'] === $tempId && $row['name'] === 'Временная награда 2') {
            $renamed = true;
        }
    }
    $check('cache sees rename', $renamed);

    $owner = $makeUser('Наградов', 'Тест');
    $other = $makeUser('Яковлев', 'Пётр');
    $typeId = $makeCategory('Проверка видимости');
    $today = new Date();
    $base = [
        'TYPE_ID' => $typeId,
        'USER_ID' => $owner,
        'AWARDED_AT' => $today,
        'AWARD_YEAR' => (int) $today->format('Y'),
        'STATUS' => AwardTable::STATUS_DRAFT,
        'SNAP_FULL_NAME' => 'Наградов Тест',
        'CREATED_AT' => new DateTime(),
    ];
    $rejected = true;
    foreach (['TYPE_ID', 'USER_ID', 'AWARDED_AT', 'SNAP_FULL_NAME'] as $missing) {
        $fields = $base;
        unset($fields[$missing]);
        try {
            $result = AwardTable::add($fields);
            if ($result->isSuccess()) {
                $awards[] = (int) $result->getId();
                $rejected = false;
            }
        } catch (\Throwable) {
        }
    }
    $check('required fields', $rejected);

    $awardId = $addAward($typeId, $owner, 'Наградов Тест', AwardTable::STATUS_DRAFT, $today);
    $duplicateOk = false;
    try {
        $duplicate = AwardTable::add($base);
        if ($duplicate->isSuccess()) {
            $awards[] = (int) $duplicate->getId();
        } else {
            $duplicateOk = true;
        }
    } catch (\Throwable) {
        $duplicateOk = true;
    }
    $check('unique day', $duplicateOk);

    $check('draft hidden', !$seen(Visibility::publicFilter($typeId), $awardId) && !$seen(Visibility::ownFilter($owner), $awardId));
    AwardTable::update($awardId, [
        'STATUS' => AwardTable::STATUS_PUBLISHED,
        'PUBLISHED_AT' => new DateTime(),
        'PUBLISHED_BY' => $owner,
    ]);
    $check('published visible', $seen(Visibility::publicFilter($typeId), $awardId) && $seen(Visibility::ownFilter($owner), $awardId));
    AwardTable::update($awardId, [
        'STATUS' => AwardTable::STATUS_UNPUBLISHED,
        'UNPUBLISHED_AT' => new DateTime(),
    ]);
    $check('unpublished hidden', !$seen(Visibility::publicFilter($typeId), $awardId) && !$seen(Visibility::ownFilter($owner), $awardId));
    AwardTable::update($awardId, [
        'STATUS' => AwardTable::STATUS_PUBLISHED,
        'PUBLISHED_AT' => new DateTime(),
        'UNPUBLISHED_AT' => null,
    ]);

    if (!$element->Update($typeId, ['ACTIVE' => 'N'])) {
        throw new RuntimeException((string) $element->LAST_ERROR);
    }
    $check('inactive category hidden', !$seen(Visibility::publicFilter($typeId), $awardId) && !$seen(Visibility::ownFilter($owner), $awardId));
    if (!$element->Update($typeId, ['ACTIVE' => 'Y'])) {
        throw new RuntimeException((string) $element->LAST_ERROR);
    }
    $check('category active again', $seen(Visibility::publicFilter($typeId), $awardId) && $seen(Visibility::ownFilter($owner), $awardId));

    $account = new \CUser();
    if (!$account->Update($owner, ['ACTIVE' => 'N'])) {
        throw new RuntimeException((string) $account->LAST_ERROR);
    }
    $check('inactive user', !$seen(Visibility::publicFilter($typeId), $awardId) && $seen(Visibility::ownFilter($owner), $awardId));
    if (!$account->Update($owner, ['ACTIVE' => 'Y'])) {
        throw new RuntimeException((string) $account->LAST_ERROR);
    }

    $dismiss = Employee::dismissField();
    if ($dismiss === null) {
        $skip('dismissal date', 'user field is missing');
    } else {
        $yesterday = (new Date())->add('-1 day');
        if (!$account->Update($owner, [$dismiss => $yesterday->format('d.m.Y')])) {
            throw new RuntimeException((string) $account->LAST_ERROR);
        }
        $check('dismissed yesterday', !$seen(Visibility::publicFilter($typeId), $awardId) && $seen(Visibility::ownFilter($owner), $awardId));
        if (!$account->Update($owner, [$dismiss => (new Date())->format('d.m.Y')])) {
            throw new RuntimeException((string) $account->LAST_ERROR);
        }
        $check('dismissed today', $seen(Visibility::publicFilter($typeId), $awardId));
    }

    $orderDay = new Date('2020-06-01', 'Y-m-d');
    $addAward($typeId, $other, 'Яковлев Пётр', AwardTable::STATUS_PUBLISHED, $orderDay);
    $addAward($typeId, $owner, 'Абрамов Иван', AwardTable::STATUS_PUBLISHED, $orderDay);
    $names = [];
    $ordered = AwardTable::getList([
        'filter' => ['=TYPE_ID' => $typeId, '=AWARDED_AT' => $orderDay],
        'select' => ['SNAP_FULL_NAME'],
        'order' => AwardTable::ORDER,
    ]);
    while ($row = $ordered->fetch()) {
        $names[] = (string) $row['SNAP_FULL_NAME'];
    }
    $check('order by name', $names === ['Абрамов Иван', 'Яковлев Пётр']);

    global $APPLICATION;
    $APPLICATION->ResetException();
    $blocked = \CIBlockElement::Delete($typeId);
    $exception = $APPLICATION->GetException();
    $text = is_object($exception) ? (string) $exception->GetString() : '';
    $expected = (string) Loc::getMessage('BELVEB_AWARDS_CATEGORY_HAS_AWARDS');
    $check('delete blocked', $blocked === false && $text === $expected);

    foreach ($awards as $id) {
        AwardTable::delete($id);
    }
    $awards = [];
    $APPLICATION->ResetException();
    $removed = \CIBlockElement::Delete($typeId);
    $check('delete without awards', $removed === true);
    if ($removed) {
        $elements = array_values(array_filter($elements, static fn (int $id): bool => $id !== $typeId));
    }

    if (!function_exists('imagecreatetruecolor')) {
        $skip('files', 'gd is missing');
    } else {
        $path = tempnam(sys_get_temp_dir(), 'awd');
        if (!is_string($path)) {
            throw new RuntimeException('temp file was not created');
        }
        $image = imagecreatetruecolor(8, 8);
        imagepng($image, $path);
        imagedestroy($image);
        $upload = \CFile::MakeFileArray($path);
        if (!is_array($upload)) {
            throw new RuntimeException('file array was not created');
        }
        $upload['name'] = 'award-selftest.png';
        $fileId = Files::save($upload, Files::KIND_PHOTO);
        $files[] = $fileId;
        $stored = FileTable::getByPrimary($fileId)->fetch();
        $check('file saved', is_array($stored) && (string) ($stored['MODULE_ID'] ?? '') === Files::MODULE_ID);
        Files::delete($fileId);
        Files::delete(null);
        Files::delete(0);
        $files = array_values(array_filter($files, static fn (int $id): bool => $id !== $fileId));
        $check('file deleted', !is_array(FileTable::getByPrimary($fileId)->fetch()));
        @unlink($path);
    }
} catch (\Throwable $exception) {
    $check('mutation ' . $exception->getMessage(), false);
} finally {
    foreach ($files as $id) {
        Files::delete($id);
    }
    foreach ($awards as $id) {
        AwardTable::delete($id);
    }
    foreach ($elements as $id) {
        \CIBlockElement::Delete($id);
    }
    foreach ($users as $id) {
        \CUser::Delete($id);
    }
    try {
        $connection->rollbackTransaction();
    } catch (\Throwable) {
    }
    foreach ($files as $id) {
        Files::delete($id);
    }
    foreach ($awards as $id) {
        try {
            AwardTable::delete($id);
        } catch (\Throwable) {
        }
    }
    foreach ($elements as $id) {
        \CIBlockElement::Delete($id);
    }
    foreach ($users as $id) {
        \CUser::Delete($id);
    }
}

echo ($failed ? 'FAIL' : 'ok') . PHP_EOL;
exit($failed ? 1 : 0);
