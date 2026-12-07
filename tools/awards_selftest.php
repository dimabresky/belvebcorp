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
use Belveb\Awards\AwardCard;
use Belveb\Awards\AwardInput;
use Belveb\Awards\AwardReader;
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
    'CARD_IMG' => 'F',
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
$check(
    'access groups',
    Access::GROUPS === ['editor_awards']
    && Access::canManage(0) === false
    && Access::canDelete(0) === false
);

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
        $photoSubdir = is_array($stored) ? (string) ($stored['SUBDIR'] ?? '') : '';
        $check('file saved', is_array($stored) && (string) ($stored['MODULE_ID'] ?? '') === Files::MODULE_ID);
        $check(
            'photo subdir',
            str_contains($photoSubdir, Files::SUBDIR) && !str_contains($photoSubdir, Files::SCAN_SUBDIR)
        );
        $scanUpload = $upload;
        $scanUpload['name'] = 'award-selftest-scan.png';
        $scanFileId = Files::save($scanUpload, Files::KIND_SCAN);
        $files[] = $scanFileId;
        $scanStored = FileTable::getByPrimary($scanFileId)->fetch();
        $scanSubdir = is_array($scanStored) ? (string) ($scanStored['SUBDIR'] ?? '') : '';
        $check('scan subdir', str_contains($scanSubdir, Files::SCAN_SUBDIR));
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

        $putAward = static function (array $fields) use (&$awards): int {
            $result = AwardTable::add($fields);
            if (!$result->isSuccess()) {
                throw new RuntimeException(implode('; ', $result->getErrorMessages()));
            }
            $id = (int) $result->getId();
            $awards[] = $id;

            return $id;
        };
        $publishedRow = static function (
            int $typeId,
            int $userId,
            string $name,
            Date $date,
            array $extra = []
        ) use ($putAward): int {
            return $putAward(array_merge([
                'TYPE_ID' => $typeId,
                'USER_ID' => $userId,
                'AWARDED_AT' => $date,
                'AWARD_YEAR' => (int) $date->format('Y'),
                'STATUS' => AwardTable::STATUS_PUBLISHED,
                'REASON' => 'E2E-TEST',
                'SNAP_FULL_NAME' => $name,
                'PUBLISHED_AT' => new DateTime(),
                'CREATED_AT' => new DateTime(),
            ], $extra));
        };

        $tabs = AwardReader::tabs();
        $activeCodes = array_map(static fn (array $row): string => (string) $row['code'], $tabs);
        $inactiveCode = '';
        foreach (Categories::all(false) as $row) {
            if ($row['id'] === $inactive) {
                $inactiveCode = (string) $row['code'];
            }
        }
        $check('tabs active only', $tabs !== [] && ($inactiveCode === '' || !in_array($inactiveCode, $activeCodes, true)));
        $first = AwardReader::resolveTab(null);
        $check('resolveTab empty', is_array($first) && (string) $first['code'] === (string) ($tabs[0]['code'] ?? ''));
        $check('resolveTab unknown', is_array(AwardReader::resolveTab('__unknown__')) && AwardReader::resolveTab('__unknown__')['code'] === $first['code']);
        $known = AwardReader::resolveTab((string) ($tabs[0]['code'] ?? ''));
        $check('resolveTab known', is_array($known) && $known['code'] === $first['code']);

        AwardTable::update($awardId, ['REASON' => 'E2E-TEST', 'BADGE_TEXT' => 'Плашка E2E']);
        AwardReader::clearCache();
        $visCat = $makeCategory('E2E-TEST vis');
        $visUser = $makeUser('Публичный', 'Альфа', [$groupId]);
        $visBeta = $makeUser('Публичный', 'Бета', [$groupId]);
        $visDraft = $makeUser('Черновик', 'Видимость', [$groupId]);
        $visGone = $makeUser('Снятый', 'Видимость', [$groupId]);
        $visOut = $makeUser('Уволенный', 'Вчера', [$groupId]);
        $visToday = $makeUser('Уволенный', 'Сегодня', [$groupId]);
        $dayOld = (new Date())->add('-2 day');
        $dayMid = (new Date())->add('-1 day');
        $visPublished = $publishedRow($visCat, $visUser, 'Яковлев Альфа', $today, ['BADGE_TEXT' => 'Плашка E2E']);
        $visOlder = $publishedRow($visCat, $visBeta, 'Андреев Бета', $dayOld);
        $visMiddle = $publishedRow($visCat, $visUser, 'Яковлев Альфа', $dayMid);
        $draftId = $putAward([
            'TYPE_ID' => $visCat,
            'USER_ID' => $visDraft,
            'AWARDED_AT' => $today,
            'AWARD_YEAR' => (int) $today->format('Y'),
            'STATUS' => AwardTable::STATUS_DRAFT,
            'REASON' => 'E2E-TEST',
            'SNAP_FULL_NAME' => 'Черновик Видимость',
            'CREATED_AT' => new DateTime(),
        ]);
        $unpublishedId = $publishedRow($visCat, $visGone, 'Снятый Видимость', $today);
        AwardTable::update($unpublishedId, ['STATUS' => AwardTable::STATUS_UNPUBLISHED]);
        $dismissedId = $publishedRow($visCat, $visOut, 'Уволенный Вчера', $today);
        $leavingId = $publishedRow($visCat, $visToday, 'Уволенный Сегодня', $today);
        $dismiss = Employee::dismissField();
        if ($dismiss === null) {
            $skip('public dismiss', 'user field is missing');
        } else {
            $account = new \CUser();
            if (!$account->Update($visOut, [$dismiss => (new Date())->add('-1 day')->format('d.m.Y')])) {
                throw new RuntimeException((string) $account->LAST_ERROR);
            }
            if (!$account->Update($visToday, [$dismiss => $today->format('d.m.Y')])) {
                throw new RuntimeException((string) $account->LAST_ERROR);
            }
        }
        AwardReader::clearCache();
        $page = AwardReader::publicPage($visCat, 1);
        $ids = array_map(static fn (array $row): int => (int) $row['id'], $page['items']);
        $check('public published', in_array($visPublished, $ids, true) && in_array($leavingId, $ids, true));
        $check(
            'public hidden',
            !in_array($draftId, $ids, true)
            && !in_array($unpublishedId, $ids, true)
            && ($dismiss === null || !in_array($dismissedId, $ids, true))
        );
        $orderCat = $makeCategory('E2E-TEST order');
        $orderUserA = $makeUser('Яковлев', 'Порядок', [$groupId]);
        $orderUserB = $makeUser('Андреев', 'Порядок', [$groupId]);
        $orderUserC = $makeUser('Борисов', 'Порядок', [$groupId]);
        $orderOld = $publishedRow($orderCat, $orderUserC, 'Борисов Порядок', $dayOld);
        $orderMid = $publishedRow($orderCat, $orderUserB, 'Андреев Порядок', $dayMid);
        $orderNew = $publishedRow($orderCat, $orderUserA, 'Яковлев Порядок', $today);
        AwardReader::clearCache();
        $ordered = array_map(
            static fn (array $row): int => (int) $row['id'],
            AwardReader::publicPage($orderCat, 1)['items']
        );
        $check(
            'public order',
            ($ordered[0] ?? 0) === $orderNew
            && ($ordered[1] ?? 0) === $orderMid
            && ($ordered[2] ?? 0) === $orderOld
        );
        \CIBlockElement::SetPropertyValuesEx($orderCat, (int) $iblockId, ['LABEL_TITLE' => 'E2E-IBLOCK']);
        $afterIblock = AwardReader::publicPage($orderCat, 1);
        $check('iblock cache', (string) ($afterIblock['items'][0]['badge'] ?? '') === 'E2E-IBLOCK');

        $kindPage = AwardReader::publicPage($kind, 1);
        $kindIds = array_map(static fn (array $row): int => (int) $row['id'], $kindPage['items']);
        $check('public own category', in_array($awardId, $kindIds, true));
        $publicKeys = ['id', 'name', 'position', 'department', 'badge', 'badgeIcon', 'code', 'cardBg', 'avatar'];
        $ownKeys = ['id', 'type', 'badge', 'badgeIcon', 'code', 'year', 'date', 'reason', 'hasScan'];
        $bannerKeys = ['title', 'tizer', 'textHtml', 'image'];
        $tabKeys = ['code', 'name', 'url'];
        $sample = null;
        foreach ($kindPage['items'] as $item) {
            if ((int) $item['id'] === $awardId) {
                $sample = $item;
                break;
            }
        }
        $check('public keys', is_array($sample) && array_keys($sample) === $publicKeys);
        $check('public badge override', is_array($sample) && $sample['badge'] === 'Плашка E2E');
        $packed = json_encode($kindPage, JSON_UNESCAPED_UNICODE);
        $check(
            'public secrets',
            is_string($packed)
            && !str_contains($packed, 'SNAP_TAB_NUMBER')
            && !str_contains($packed, 'E2E-TEST')
            && !str_contains($packed, 'belveb_awards_scan')
            && !str_contains($packed, 'SCAN_ID')
            && !str_contains($packed, '/upload/belveb_awards_scan')
        );
        $own = AwardCard::own(AwardTable::getByPrimary($awardId)->fetch() ?: [], Categories::byId($kind) ?? []);
        $check('own keys', array_keys($own) === $ownKeys && $own['reason'] === 'E2E-TEST' && $own['hasScan'] === false && $own['badge'] === 'Плашка E2E');
        $banner = AwardCard::banner(Categories::byId($kind) ?? []);
        $tab = AwardCard::tab(Categories::byId($kind) ?? [], '/employers/awards/');
        $check('banner keys', array_keys($banner) === $bannerKeys);
        $check('tab keys', array_keys($tab) === $tabKeys && str_contains($tab['url'], 'tab='));
        $labelBadge = AwardCard::own(
            ['ID' => 1, 'AWARD_YEAR' => 2026, 'REASON' => '', 'SCAN_ID' => 0],
            ['name' => 'Тип', 'code' => 'honor_board', 'labelTitle' => 'Новинка']
        );
        $check('badge label title', $labelBadge['badge'] === 'Новинка');

        $again = AwardReader::publicPage($kind, 1);
        $check('public cache hit', $again === $kindPage);
        $cacheUser = $makeUser('Кеш', 'Публикация', [$groupId]);
        $pending = AwardService::create($input($kind, [$cacheUser], $today), $admin, false);
        $pendingId = (int) ($pending->created[0] ?? 0);
        if ($pendingId > 0) {
            $awards[] = $pendingId;
        }
        $cachedBefore = AwardReader::publicPage($kind, 1);
        $beforeIds = array_map(static fn (array $row): int => (int) $row['id'], $cachedBefore['items']);
        $check('cache hides draft', !in_array($pendingId, $beforeIds, true));
        AwardService::publish($pendingId, $admin);
        $cachedAfter = AwardReader::publicPage($kind, 1);
        $afterIds = array_map(static fn (array $row): int => (int) $row['id'], $cachedAfter['items']);
        $check('cache after publish', in_array($pendingId, $afterIds, true));

        $pagedCat = $makeCategory('E2E-TEST pages');
        $pageUser = $makeUser('Страниц', 'Пагинация', [$groupId]);
        for ($i = 0; $i < 13; $i++) {
            $day = (new Date())->add('-' . $i . ' day');
            $publishedRow($pagedCat, $pageUser, sprintf('Страниц %02d', $i), $day);
        }
        $firstPage = AwardReader::publicPage($pagedCat, 1);
        $secondPage = AwardReader::publicPage($pagedCat, 2);
        $clamped = AwardReader::publicPage($pagedCat, 99);
        $check(
            'public paging',
            $firstPage['total'] === 13
            && $firstPage['pages'] === 2
            && count($firstPage['items']) === 12
            && count($secondPage['items']) === 1
            && $clamped['page'] === 2
            && count($clamped['items']) === 1
        );

        $lastYear = (new Date())->add('-1 year');
        $yearUser = $makeUser('Годы', 'Фильтр', [$groupId]);
        $thisYearId = $publishedRow($visCat, $yearUser, 'Годы Фильтр', $today);
        $prevYearId = $publishedRow($visCat, $yearUser, 'Годы Фильтр', $lastYear);
        $years = AwardReader::ownYears($yearUser);
        $ownThis = AwardReader::ownList($yearUser, (int) $today->format('Y'));
        $ownPrev = AwardReader::ownList($yearUser, (int) $lastYear->format('Y'));
        $ownThisIds = array_map(static fn (array $row): int => (int) $row['id'], $ownThis);
        $ownPrevIds = array_map(static fn (array $row): int => (int) $row['id'], $ownPrev);
        $check('own years', $years !== [] && in_array((int) $today->format('Y'), $years, true) && in_array((int) $lastYear->format('Y'), $years, true));
        $check('own year filter', in_array($thisYearId, $ownThisIds, true) && !in_array($prevYearId, $ownThisIds, true) && in_array($prevYearId, $ownPrevIds, true));
        AwardTable::update($thisYearId, ['SNAP_DEPARTMENT' => 'Казначейство']);
        AwardReader::clearCache();
        $publicYear = AwardReader::publicPage($visCat, 1, AwardReader::PAGE_SIZE, (int) $today->format('Y'));
        $publicYearIds = array_map(static fn (array $row): int => (int) $row['id'], $publicYear['items']);
        $publicDept = AwardReader::publicPage($visCat, 1, AwardReader::PAGE_SIZE, 0, 'Казначейство');
        $publicDeptIds = array_map(static fn (array $row): int => (int) $row['id'], $publicDept['items']);
        $check(
            'public year filter',
            in_array($thisYearId, $publicYearIds, true)
            && !in_array($prevYearId, $publicYearIds, true)
            && in_array((int) $today->format('Y'), $publicYear['years'], true)
        );
        $check(
            'public department filter',
            $publicDeptIds === [$thisYearId]
            && in_array('Казначейство', $publicDept['departments'], true)
        );
        $check('own list published', AwardReader::ownList($left, (int) $today->format('Y')) !== []);
        $check('own dismissed', $dismiss === null || AwardReader::ownList($visOut, (int) $today->format('Y')) !== []);

        $limitCat = $makeCategory('E2E-TEST limit');
        $limitUser = $makeUser('Лимит', 'Список', [$groupId]);
        for ($i = 0; $i < 101; $i++) {
            $day = (new Date())->add('-' . $i . ' day');
            $publishedRow($limitCat, $limitUser, 'Лимит Список', $day);
        }
        $check('own list limit', count(AwardReader::ownList($limitUser, null)) === AwardReader::OWN_LIMIT);

        $scanOwner = $makeUser('Скан', 'Владелец', [$groupId]);
        $scanAward = $publishedRow($visCat, $scanOwner, 'Скан Владелец', (new Date())->add('-3 day'));
        $draftScanAward = $putAward([
            'TYPE_ID' => $visCat,
            'USER_ID' => $scanOwner,
            'AWARDED_AT' => (new Date())->add('-4 day'),
            'AWARD_YEAR' => (int) (new Date())->add('-4 day')->format('Y'),
            'STATUS' => AwardTable::STATUS_DRAFT,
            'REASON' => 'E2E-TEST',
            'SNAP_FULL_NAME' => 'Скан Черновик',
            'CREATED_AT' => new DateTime(),
        ]);
        $dateListHas = static function (array $listed, int $id): bool {
            foreach ($listed['items'] as $item) {
                if ((int) ($item['ID'] ?? 0) === $id) {
                    return true;
                }
            }

            return false;
        };
        $fourDaysAgo = (new Date())->add('-4 day');
        $tomorrow = (new Date())->add('+1 day');
        $todayRange = AdminQuery::list(['awardedFrom' => $today, 'awardedTo' => $today], 0, 200, 'ID', 'DESC');
        $check(
            'query date today range',
            $dateListHas($todayRange, $awardId) && !$dateListHas($todayRange, $draftScanAward)
        );
        $toOldOnly = AdminQuery::list(['awardedTo' => $fourDaysAgo], 0, 200, 'ID', 'DESC');
        $check(
            'query date to old only',
            $dateListHas($toOldOnly, $draftScanAward) && !$dateListHas($toOldOnly, $awardId)
        );
        $fromTomorrow = AdminQuery::list(['awardedFrom' => $tomorrow], 0, 200, 'ID', 'DESC');
        $check(
            'query date from tomorrow',
            !$dateListHas($fromTomorrow, $awardId) && !$dateListHas($fromTomorrow, $draftScanAward)
        );
        if (!function_exists('imagecreatetruecolor')) {
            $skip('ownScan file', 'gd is missing');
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
            $upload['name'] = 'award-own-scan.png';
            $scanFile = Files::save($upload, Files::KIND_SCAN);
            $files[] = $scanFile;
            AwardTable::update($scanAward, ['SCAN_ID' => $scanFile]);
            AwardTable::update($draftScanAward, ['SCAN_ID' => $scanFile]);
            $photoUpload = $upload;
            $photoUpload['name'] = 'award-own-photo.png';
            $photoFile = Files::save($photoUpload, Files::KIND_PHOTO);
            $files[] = $photoFile;
            AwardTable::update($visPublished, ['PHOTO_ID' => $photoFile]);
            AwardReader::clearCache();
            $withPhoto = AwardReader::publicPage($visCat, 1);
            $photoCard = null;
            foreach ($withPhoto['items'] as $item) {
                if ((int) $item['id'] === $visPublished) {
                    $photoCard = $item;
                    break;
                }
            }
            $check(
                'public photo resize',
                is_array($photoCard)
                && is_array($photoCard['avatar'] ?? null)
                && (string) ($photoCard['avatar']['photo'] ?? '') !== ''
            );
            $check('ownScan own', AwardReader::ownScan($scanOwner, $scanAward) === $scanFile);
            $check('anyScan', AwardReader::anyScan($scanAward) === $scanFile);
            $check('ownScan draft', AwardReader::ownScan($scanOwner, $draftScanAward) === null);
            @unlink($path);
        }
        $check('ownScan none', AwardReader::ownScan($left, $awardId) === null);
        $check('ownScan foreign', AwardReader::ownScan($outsider, $scanAward) === null);

        \CBitrixComponent::includeComponentClass('belveb:awards');
        \CBitrixComponent::includeComponentClass('belveb:awards.my');
        $publicComponent = new AwardsComponent();
        $publicComponent->arParams = $publicComponent->onPrepareComponentParams([]);
        $list = $publicComponent->listAction((string) (Categories::byId($kind)['code'] ?? ''), 1);
        $listKeys = is_array($list) ? array_keys($list) : [];
        $check(
            'listAction keys',
            $listKeys === ['tab', 'banner', 'items', 'total', 'page', 'pages', 'status', 'year', 'department', 'years', 'departments']
        );
        $unknownList = $publicComponent->listAction('__unknown__', 1);
        $check(
            'listAction unknown tab',
            is_array($unknownList) && $unknownList['tab'] === (string) (AwardReader::tabs()[0]['code'] ?? '')
        );
        $myComponent = new AwardsMyComponent();
        $myComponent->arParams = $myComponent->onPrepareComponentParams([]);
        $GLOBALS['USER'] = new \CUser();
        $GLOBALS['USER']->Authorize($left);
        $ownJson = $myComponent->listAction((int) $today->format('Y'));
        $check(
            'my listAction keys',
            is_array($ownJson) && array_keys($ownJson) === ['year', 'years', 'items', 'status']
        );
        $GLOBALS['USER']->Logout();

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
        if ($batchValue !== '') {
            $batchPrefix = substr($batchValue, 0, 8);
            $byBatchPrefix = AdminQuery::list(['batchId' => $batchPrefix], 0, 50, 'ID', 'DESC');
            $check('query batch prefix', $byBatchPrefix['total'] === $byBatch['total']);
            $noBatch = AdminQuery::list([], 0, 50, 'ID', 'DESC');
            $byBatchShort = AdminQuery::list(['batchId' => substr($batchValue, 0, 7)], 0, 50, 'ID', 'DESC');
            $check('query batch ignored short', $byBatchShort['total'] === $noBatch['total']);
            $byBatchNonHex = AdminQuery::list(['batchId' => 'zzzzzzzz'], 0, 50, 'ID', 'DESC');
            $check('query batch ignored non-hex', $byBatchNonHex['total'] === $noBatch['total']);
            $byFindBatch = AdminQuery::list(['employee' => $batchPrefix], 0, 50, 'ID', 'DESC');
            $check('query find batch prefix', $byFindBatch['total'] === $byBatch['total']);
            if (preg_match('/^\d{8,32}$/', $batchPrefix) === 1) {
                $byFindDigitBatch = AdminQuery::list(['employee' => $batchPrefix], 0, 50, 'ID', 'DESC');
                $check('query find digit batch prefix', $byFindDigitBatch['total'] === $byBatch['total']);
            }
        }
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

$phpJs = static function (string $dir): array {
    $files = [];
    if (!is_dir($dir)) {
        return $files;
    }
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($iterator as $file) {
        if ($file->isFile() && preg_match('/\.(php|js)$/', $file->getFilename()) === 1) {
            $files[] = $file->getPathname();
        }
    }

    return $files;
};
$hits = static function (array $files): array {
    $found = [];
    foreach ($files as $path) {
        $text = (string) file_get_contents($path);
        if (str_contains($text, 'Extension::load')) {
            $found[] = $path;
        }
    }

    return $found;
};
$myHits = $hits($phpJs($documentRoot . '/local/components/belveb/awards.my'));
$awardsHits = $hits($phpJs($documentRoot . '/local/components/belveb/awards'));
$check('awards.my no Extension::load', $myHits === []);
$check('awards Extension::load once', count($awardsHits) === 1);
if (count($awardsHits) === 1) {
    $text = (string) file_get_contents($awardsHits[0]);
    $check(
        'awards Extension::load guest',
        str_contains($text, 'IsAuthorized') && str_contains($text, "Extension::load('ui.vue3')")
    );
}

echo ($failed ? 'FAIL' : 'ok') . PHP_EOL;
exit($failed ? 1 : 0);
