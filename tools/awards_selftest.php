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
use Belveb\Awards\AdminQuery;
use Belveb\Awards\AwardInput;
use Belveb\Awards\AwardsException;
use Belveb\Awards\AwardService;
use Belveb\Awards\AwardTable;
use Belveb\Awards\Categories;
use Belveb\Awards\Employee;
use Belveb\Awards\EmployeeSearch;
use Belveb\Awards\Files;
use Belveb\Awards\Visibility;
use Belveb\AwardsInstaller;
use Bitrix\Main\Application;
use Bitrix\Main\FileTable;
use Bitrix\Main\GroupTable;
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

$makeUser = static function (string $last, string $first, array $groups = []) use (&$users): int {
    $login = 'awards.selftest.' . bin2hex(random_bytes(4));
    $user = new \CUser();
    $fields = [
        'LOGIN' => $login,
        'EMAIL' => $login . '@example.com',
        'PASSWORD' => 'AwardsSelftest1!',
        'CONFIRM_PASSWORD' => 'AwardsSelftest1!',
        'ACTIVE' => 'Y',
        'NAME' => $first,
        'LAST_NAME' => $last,
        'WORK_POSITION' => 'Специалист',
        'WORK_DEPARTMENT' => 'Отдел',
    ];
    if ($groups !== []) {
        $fields['GROUP_ID'] = $groups;
    }
    $id = (int) $user->Add($fields);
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

    $employer = GroupTable::getList([
        'filter' => ['=STRING_ID' => 'employer'],
        'select' => ['ID'],
        'limit' => 1,
    ])->fetch();
    $groupId = is_array($employer) ? (int) $employer['ID'] : 0;
    if ($groupId < 1) {
        $skip('award service', 'employer group is missing');
    } else {
        $code = static function (callable $call): string {
            try {
                $call();
            } catch (AwardsException $exception) {
                return $exception->error;
            } catch (\Throwable) {
                return 'generic';
            }

            return '';
        };
        $input = static function (int $typeId, array $ids, Date $date, ?array $photo = null, ?array $scan = null): AwardInput {
            return new AwardInput($typeId, $ids, $date, 'Основание', '', $photo, $scan, false, false);
        };
        $admin = $makeUser('Админов', 'Сервис', [1]);
        $left = $makeUser('Самопроверка', 'Анна', [$groupId]);
        $right = $makeUser('Самопроверка', 'Борис', [$groupId]);
        $other = $makeUser('Самопроверка', 'Вера', [$groupId]);
        $outsider = $makeUser('Самопроверка', 'Гость', [$groupId]);
        $kind = $makeCategory('Сервис наград');
        $inactive = $makeCategory('Неактивная награда');
        $inactiveElement = new \CIBlockElement();
        if (!$inactiveElement->Update($inactive, ['ACTIVE' => 'N'])) {
            throw new RuntimeException((string) $inactiveElement->LAST_ERROR);
        }
        $today = new Date();
        $tab = Employee::tabNumberField();
        if ($tab !== null) {
            $account = new \CUser();
            if (!$account->Update($left, [$tab => '900001'])) {
                throw new RuntimeException((string) $account->LAST_ERROR);
            }
        }

        $created = AwardService::create($input($kind, [$left], $today), $admin, false);
        $check('create one', count($created->created) === 1 && $created->batchId === null);
        $awardId = (int) ($created->created[0] ?? 0);
        if ($awardId > 0) {
            $awards[] = $awardId;
        }
        $stored = $awardId > 0 ? AwardTable::getByPrimary($awardId)->fetch() : null;
        $check(
            'create draft snapshot',
            is_array($stored)
            && (string) ($stored['STATUS'] ?? '') === AwardTable::STATUS_DRAFT
            && (string) ($stored['BATCH_ID'] ?? '') === ''
            && (string) ($stored['SNAP_FULL_NAME'] ?? '') !== ''
            && (int) ($stored['AWARD_YEAR'] ?? 0) === (int) $today->format('Y')
        );
        $check('duplicate create', $code(static fn () => AwardService::create($input($kind, [$left], $today), $admin, false)) === 'duplicate');

        $bulk = AwardService::create($input($kind, [$left, $right], $today), $admin, false);
        foreach ($bulk->created as $bulkId) {
            $awards[] = $bulkId;
        }
        $bulkRow = isset($bulk->created[0]) ? AwardTable::getByPrimary((int) $bulk->created[0])->fetch() : null;
        $check(
            'bulk partial',
            count($bulk->created) === 1
            && count($bulk->skipped) === 1
            && ($bulk->skipped[0]['error'] ?? '') === 'duplicate'
            && is_array($bulkRow)
            && (string) ($bulkRow['BATCH_ID'] ?? '') !== ''
        );

        if (!function_exists('imagecreatetruecolor')) {
            $skip('service files', 'gd is missing');
        } else {
            $path = tempnam(sys_get_temp_dir(), 'awd');
            if (!is_string($path)) {
                throw new RuntimeException('temp file was not created');
            }
            $image = imagecreatetruecolor(8, 8);
            imagepng($image, $path);
            imagedestroy($image);
            $upload = [
                'name' => 'award-selftest.png',
                'type' => 'image/png',
                'tmp_name' => $path,
                'error' => UPLOAD_ERR_OK,
                'size' => (int) filesize($path),
            ];
            $withFile = $makeUser('Самопроверка', 'Фото', [$groupId]);
            $withCopy = $makeUser('Самопроверка', 'Копия', [$groupId]);
            $fileCategory = $makeCategory('Награда с файлом');
            $copied = AwardService::create(
                $input($fileCategory, [$withFile, $withCopy], $today, $upload, null),
                $admin,
                false
            );
            foreach ($copied->created as $copiedId) {
                $awards[] = $copiedId;
            }
            $photoIds = [];
            foreach ($copied->created as $copiedId) {
                $copiedRow = AwardTable::getByPrimary((int) $copiedId)->fetch();
                $photoId = is_array($copiedRow) ? (int) ($copiedRow['PHOTO_ID'] ?? 0) : 0;
                $scanId = is_array($copiedRow) ? (int) ($copiedRow['SCAN_ID'] ?? 0) : 0;
                if ($photoId > 0) {
                    $photoIds[] = $photoId;
                    $files[] = $photoId;
                }
                if ($scanId > 0) {
                    $files[] = $scanId;
                }
            }
            $check('file copies', count($copied->created) === 2 && count(array_unique($photoIds)) === 2);
            if (count($photoIds) === 2) {
                AwardService::delete((int) $copied->created[0], $admin);
                $check('file copy survives', is_array(FileTable::getByPrimary($photoIds[1])->fetch()));
                $check('deleted file is gone', !is_array(FileTable::getByPrimary($photoIds[0])->fetch()));
            }
            @unlink($path);
        }

        $check('inactive category', $code(static fn () => AwardService::create($input($inactive, [$other], $today), $admin, false)) === 'category_inactive');
        $tomorrow = (new Date())->add('+1 day');
        $check('future date', $code(static fn () => AwardService::create($input($kind, [$other], $tomorrow), $admin, false)) === 'date');
        $check('bulk limit', $code(static fn () => AwardService::create($input($kind, range(1, 101), $today), $admin, false)) === 'bulk_limit');
        $check('no users', $code(static fn () => AwardService::create($input($kind, [], $today), $admin, false)) === 'no_users');

        $check('publish draft', $code(static function () use ($awardId, $admin): void {
            $row = AwardService::publish($awardId, $admin);
            if (!($row['PUBLISHED_AT'] instanceof \Bitrix\Main\Type\DateTime)) {
                throw new RuntimeException('published at is empty');
            }
        }) === '');
        $check('unpublish', $code(static function () use ($awardId, $admin): void {
            $row = AwardService::unpublish($awardId, $admin);
            if (!($row['UNPUBLISHED_AT'] instanceof \Bitrix\Main\Type\DateTime)) {
                throw new RuntimeException('unpublished at is empty');
            }
        }) === '');
        $check('publish again', $code(static function () use ($awardId, $admin): void {
            $row = AwardService::publish($awardId, $admin);
            if (($row['UNPUBLISHED_AT'] ?? null) !== null) {
                throw new RuntimeException('unpublished at was kept');
            }
        }) === '');
        $fresh = AwardService::create($input($kind, [$other], $today), $admin, false);
        $freshId = (int) ($fresh->created[0] ?? 0);
        if ($freshId > 0) {
            $awards[] = $freshId;
        }
        $check('unpublish draft', $freshId > 0 && $code(static fn () => AwardService::unpublish($freshId, $admin)) === 'transition');

        $renamed = AwardService::update($freshId, $input($kind, [$outsider], $today), $admin);
        $check('draft user change', (int) ($renamed['USER_ID'] ?? 0) === $outsider && str_contains((string) ($renamed['SNAP_FULL_NAME'] ?? ''), 'Гость'));
        $kindElement = new \CIBlockElement();
        if (!$kindElement->Update($kind, ['ACTIVE' => 'N'])) {
            throw new RuntimeException((string) $kindElement->LAST_ERROR);
        }
        $keptReason = (string) (AwardTable::getByPrimary($freshId)->fetch()['REASON'] ?? '');
        $check(
            'save and publish rejects inactive',
            $code(static fn () => AwardService::update($freshId, $input($kind, [$outsider], $today), $admin, true)) === 'category_inactive'
            && (string) (AwardTable::getByPrimary($freshId)->fetch()['STATUS'] ?? '') === AwardTable::STATUS_DRAFT
            && (string) (AwardTable::getByPrimary($freshId)->fetch()['REASON'] ?? '') === $keptReason
        );
        if (!$kindElement->Update($kind, ['ACTIVE' => 'Y'])) {
            throw new RuntimeException((string) $kindElement->LAST_ERROR);
        }
        $publishedEdit = AwardService::update(
            $freshId,
            new AwardInput($kind, [$outsider], $today, 'Основание публикации', '', null, null, false, false),
            $admin,
            true
        );
        $check(
            'save and publish together',
            (string) ($publishedEdit['STATUS'] ?? '') === AwardTable::STATUS_PUBLISHED
            && (string) ($publishedEdit['REASON'] ?? '') === 'Основание публикации'
            && ($publishedEdit['PUBLISHED_AT'] ?? null) instanceof DateTime
        );
        $check('published user locked', $code(static fn () => AwardService::update($awardId, $input($kind, [$outsider], $today), $admin)) === 'employee_locked');

        $moved = new \CUser();
        if (!$moved->Update($left, ['WORK_POSITION' => 'Редактор снимка'])) {
            throw new RuntimeException((string) $moved->LAST_ERROR);
        }
        $refreshed = AwardService::refreshSnapshot($awardId, $admin);
        $check('refresh snapshot', (string) ($refreshed['SNAP_POSITION'] ?? '') === 'Редактор снимка');

        if (!function_exists('imagecreatetruecolor')) {
            $skip('delete files', 'gd is missing');
        } else {
            $path = tempnam(sys_get_temp_dir(), 'awd');
            if (!is_string($path)) {
                throw new RuntimeException('temp file was not created');
            }
            $image = imagecreatetruecolor(8, 8);
            imagepng($image, $path);
            imagedestroy($image);
            $scanPath = $path . '.scan.png';
            if (!copy($path, $scanPath)) {
                throw new RuntimeException('scan copy was not created');
            }
            $upload = [
                'name' => 'award-delete.png',
                'type' => 'image/png',
                'tmp_name' => $path,
                'error' => UPLOAD_ERR_OK,
                'size' => (int) filesize($path),
            ];
            $scan = $upload;
            $scan['tmp_name'] = $scanPath;
            $scan['size'] = (int) filesize($scanPath);
            $doomedUser = $makeUser('Самопроверка', 'Удаление', [$groupId]);
            $doomedCategory = $makeCategory('Награда на удаление');
            $doomed = AwardService::create($input($doomedCategory, [$doomedUser], $today, $upload, $scan), $admin, false);
            $doomedId = (int) ($doomed->created[0] ?? 0);
            $doomedRow = $doomedId > 0 ? AwardTable::getByPrimary($doomedId)->fetch() : null;
            $doomedPhoto = is_array($doomedRow) ? (int) ($doomedRow['PHOTO_ID'] ?? 0) : 0;
            $doomedScan = is_array($doomedRow) ? (int) ($doomedRow['SCAN_ID'] ?? 0) : 0;
            if ($doomedPhoto > 0) {
                $files[] = $doomedPhoto;
            }
            if ($doomedScan > 0) {
                $files[] = $doomedScan;
            }
            if ($doomedId > 0) {
                AwardService::delete($doomedId, $admin);
            }
            $check(
                'delete row and files',
                $doomedId > 0
                && !is_array(AwardTable::getByPrimary($doomedId)->fetch())
                && !is_array(FileTable::getByPrimary($doomedPhoto)->fetch())
                && !is_array(FileTable::getByPrimary($doomedScan)->fetch())
            );
            @unlink($path);
            @unlink($scanPath);
        }

        $batchValue = is_array($bulkRow) ? (string) ($bulkRow['BATCH_ID'] ?? '') : '';
        $byStatus = AdminQuery::list(['status' => AwardTable::STATUS_DRAFT], 0, 50, 'ID', 'DESC');
        $byYear = AdminQuery::list(['year' => (int) $today->format('Y')], 0, 50, 'ID', 'DESC');
        $byBatch = AdminQuery::list(['batchId' => $batchValue], 0, 50, 'ID', 'DESC');
        $byName = AdminQuery::list(['employee' => 'Самопроверка'], 0, 50, 'ID', 'DESC');
        $check('query status', $byStatus['total'] > 0);
        $check('query year', $byYear['total'] > 0);
        $check('query years', in_array((int) $today->format('Y'), AdminQuery::years(), true));
        $check('query batch', $batchValue !== '' && $byBatch['total'] === 1);
        $check('query employee name', $byName['total'] > 0);
        if ($tab === null) {
            $skip('query tab number', 'user field is missing');
        } else {
            $byTab = AdminQuery::list(['employee' => '900001'], 0, 50, 'ID', 'DESC');
            $check('query tab number', $byTab['total'] > 0);
        }
        $dismiss = Employee::dismissField();
        if ($dismiss === null) {
            $skip('query dismissed', 'user field is missing');
        } else {
            $dismissedUser = new \CUser();
            $yesterday = (new Date())->add('-1 day');
            if (!$dismissedUser->Update($right, [$dismiss => $yesterday->format('d.m.Y')])) {
                throw new RuntimeException((string) $dismissedUser->LAST_ERROR);
            }
            $byDismissed = AdminQuery::list(['dismissed' => 'Y', 'employee' => 'Борис'], 0, 50, 'ID', 'DESC');
            $check('query dismissed', $byDismissed['total'] > 0);
        }

        $foundByName = EmployeeSearch::find('Самопро');
        $foundIds = array_map(static fn (array $row): int => $row['id'], $foundByName);
        $check('search by name', in_array($left, $foundIds, true));
        if ($tab === null) {
            $skip('search by tab number', 'user field is missing');
        } else {
            $foundByTab = EmployeeSearch::find('900001');
            $tabIds = array_map(static fn (array $row): int => $row['id'], $foundByTab);
            $check('search by tab number', in_array($left, $tabIds, true));
        }
        if ($dismiss === null) {
            $skip('search hides dismissed', 'user field is missing');
        } else {
            $hidden = EmployeeSearch::find('Борис');
            $hiddenIds = array_map(static fn (array $row): int => $row['id'], $hidden);
            $check('search hides dismissed', !in_array($right, $hiddenIds, true));
        }

        $empty = new AwardInput(0, [], null, '', '', null, null, false, false);
        $check('access create', $code(static fn () => AwardService::create($empty, $outsider, false)) === 'access');
        $check('access update', $code(static fn () => AwardService::update($awardId, $empty, $outsider)) === 'access');
        $check('access publish', $code(static fn () => AwardService::publish($awardId, $outsider)) === 'access');
        $check('access unpublish', $code(static fn () => AwardService::unpublish($awardId, $outsider)) === 'access');
        $check('access delete', $code(static fn () => AwardService::delete($awardId, $outsider)) === 'access');
        $check('access snapshot', $code(static fn () => AwardService::refreshSnapshot($awardId, $outsider)) === 'access');
    }
} catch (\Throwable $exception) {
    $check('mutation ' . $exception->getMessage(), false);
} finally {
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
