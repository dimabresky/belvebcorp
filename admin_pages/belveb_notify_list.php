<?php

require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_before.php';

use Belveb\Notify\Access;
use Belveb\Notify\AdminLog;
use Belveb\Notify\AdminView;
use Belveb\Notify\Audience;
use Belveb\Notify\NotificationService;
use Belveb\Notify\NotifyException;
use Belveb\Notify\Type\TypeRegistry;
use Belveb\NotifyInstaller;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Type\Date;
use Bitrix\Main\Type\DateTime;
use Bitrix\Main\UserTable;

Loc::loadMessages(__FILE__);
Access::requirePage();

$parseDate = static function (mixed $raw): ?Date {
    if ($raw instanceof Date) {
        return $raw;
    }
    $raw = trim((string) $raw);
    if ($raw === '') {
        return null;
    }
    foreach (['Y-m-d', 'd.m.Y', 'd.m.Y H:i:s', 'Y-m-d H:i:s'] as $format) {
        try {
            return new Date($raw, $format);
        } catch (\Throwable) {
        }
    }
    try {
        return new Date($raw);
    } catch (\Throwable) {
        return null;
    }
};

$userHtml = static function (?int $userId, array $users, string $emptyKey): string {
    $label = htmlspecialcharsbx(AdminView::userLabel($userId, $users, $emptyKey));
    if ($userId === null || $userId < 1 || !isset($users[$userId])) {
        return $label;
    }

    return '<a href="user_edit.php?lang=' . LANGUAGE_ID . '&ID=' . $userId . '">' . $label . '</a>';
};

$sTableID = 'tbl_belveb_notify';
$oSort = new CAdminUiSorting($sTableID, 'CREATED_AT', 'desc');
$lAdmin = new CAdminUiList($sTableID, $oSort);

$typeItems = ['' => Loc::getMessage('BELVEB_NOTIFY_ADM_ALL')];
foreach (TypeRegistry::codes() as $code) {
    $typeItems[$code] = AdminView::typeName($code);
}
$audienceItems = [
    '' => Loc::getMessage('BELVEB_NOTIFY_ADM_ALL'),
    Audience::USERS => AdminView::audienceName(Audience::USERS),
    Audience::EMPLOYEES => AdminView::audienceName(Audience::EMPLOYEES),
    Audience::BOSSES => AdminView::audienceName(Audience::BOSSES),
    Audience::EMPLOYEES_BOSSES => AdminView::audienceName(Audience::EMPLOYEES_BOSSES),
];
$sourceItems = [
    '' => Loc::getMessage('BELVEB_NOTIFY_ADM_ALL'),
    'booking' => AdminView::sourceName('booking', null),
    'birthday_congrat' => AdminView::sourceName('birthday_congrat', null),
    'admin' => AdminView::sourceName('admin', null),
];

$filterFields = [
    [
        'id' => 'TYPE',
        'name' => Loc::getMessage('BELVEB_NOTIFY_ADM_FILTER_TYPE'),
        'type' => 'list',
        'items' => $typeItems,
        'filterable' => '',
    ],
    [
        'id' => 'CREATED_AT',
        'name' => Loc::getMessage('BELVEB_NOTIFY_ADM_FILTER_CREATED'),
        'type' => 'date',
    ],
    [
        'id' => 'AUTHOR_ID',
        'name' => Loc::getMessage('BELVEB_NOTIFY_ADM_FILTER_AUTHOR'),
        'type' => 'number',
        'filterable' => '',
    ],
    [
        'id' => 'AUDIENCE',
        'name' => Loc::getMessage('BELVEB_NOTIFY_ADM_FILTER_AUDIENCE'),
        'type' => 'list',
        'items' => $audienceItems,
        'filterable' => '',
    ],
    [
        'id' => 'SOURCE_TYPE',
        'name' => Loc::getMessage('BELVEB_NOTIFY_ADM_FILTER_SOURCE'),
        'type' => 'list',
        'items' => $sourceItems,
        'filterable' => '',
    ],
    [
        'id' => 'TITLE',
        'name' => Loc::getMessage('BELVEB_NOTIFY_ADM_FILTER_TITLE'),
        'filterable' => '',
        'default' => true,
    ],
];

$filterValues = [];
$lAdmin->AddFilter($filterFields, $filterValues);

$serviceFilter = [];
$type = (string) ($filterValues['TYPE'] ?? '');
if (isset($typeItems[$type]) && $type !== '') {
    $serviceFilter['type'] = $type;
}
$audience = (string) ($filterValues['AUDIENCE'] ?? '');
if (isset($audienceItems[$audience]) && $audience !== '') {
    $serviceFilter['audience'] = $audience;
}
$source = (string) ($filterValues['SOURCE_TYPE'] ?? '');
if (isset($sourceItems[$source]) && $source !== '') {
    $serviceFilter['sourceType'] = $source;
}
$authorId = (int) ($filterValues['AUTHOR_ID'] ?? $filterValues['AUTHOR_ID_from'] ?? 0);
if ($authorId > 0) {
    $serviceFilter['authorId'] = $authorId;
}
$search = trim((string) ($filterValues['TITLE'] ?? ''));
if ($search !== '') {
    $serviceFilter['search'] = $search;
}
$dateFrom = $parseDate($filterValues['CREATED_AT_from'] ?? null);
if ($dateFrom !== null) {
    $serviceFilter['dateFrom'] = $dateFrom;
}
$dateTo = $parseDate($filterValues['CREATED_AT_to'] ?? null);
if ($dateTo !== null) {
    $serviceFilter['dateTo'] = $dateTo;
}

$ready = NotifyInstaller::tableReady();
$deletedCount = null;

if ($ready) {
    $groupIds = $lAdmin->GroupAction();
    if (is_array($groupIds) && check_bitrix_sessid() && Access::canManage()) {
        $action = (string) ($_REQUEST['action'] ?? $_REQUEST['action_button'] ?? '');
        if ($action === 'delete') {
            $forAll = (($_REQUEST['action_target'] ?? '') === 'selected')
                || (($_REQUEST['action_all_rows_' . $sTableID] ?? '') === 'Y');
            $ids = [];
            if ($forAll) {
                $offset = 0;
                do {
                    $chunk = NotificationService::messages($serviceFilter, $offset, 100);
                    foreach ($chunk['items'] as $item) {
                        $ids[] = (int) $item['id'];
                    }
                    $offset += 100;
                } while ($offset < (int) $chunk['total']);
            } else {
                foreach ($groupIds as $id) {
                    $id = (int) $id;
                    if ($id > 0) {
                        $ids[] = $id;
                    }
                }
            }
            $deletedCount = 0;
            foreach (array_chunk($ids, 100) as $chunkIds) {
                if ($chunkIds === []) {
                    continue;
                }
                $log = [];
                foreach ($chunkIds as $id) {
                    $message = NotificationService::message($id);
                    if ($message === null) {
                        continue;
                    }
                    $stats = NotificationService::stats([$id])[$id] ?? ['total' => 0, 'read' => 0, 'hidden' => 0];
                    $log[] = [$message, $stats];
                }
                if ($log === []) {
                    continue;
                }
                NotificationService::deleteMany(array_map(
                    static fn (array $row): int => (int) $row[0]['id'],
                    $log
                ));
                foreach ($log as [$message, $stats]) {
                    AdminLog::deleted($message, $stats);
                    $deletedCount++;
                }
            }
        }
    }
}

global $by, $order;
$sortBy = in_array((string) $by, ['ID', 'TYPE', 'CREATED_AT'], true) ? (string) $by : 'CREATED_AT';
$sortDir = strtoupper((string) $order) === 'ASC' ? 'ASC' : 'DESC';

$lAdmin->AddHeaders([
    ['id' => 'ID', 'content' => Loc::getMessage('BELVEB_NOTIFY_ADM_COL_ID'), 'sort' => 'ID', 'default' => true],
    ['id' => 'TYPE', 'content' => Loc::getMessage('BELVEB_NOTIFY_ADM_COL_TYPE'), 'sort' => 'TYPE', 'default' => true],
    ['id' => 'TITLE', 'content' => Loc::getMessage('BELVEB_NOTIFY_ADM_COL_TITLE'), 'default' => true],
    ['id' => 'AUDIENCE', 'content' => Loc::getMessage('BELVEB_NOTIFY_ADM_COL_AUDIENCE'), 'default' => true],
    ['id' => 'AUTHOR', 'content' => Loc::getMessage('BELVEB_NOTIFY_ADM_COL_AUTHOR'), 'default' => true],
    ['id' => 'CREATED_BY', 'content' => Loc::getMessage('BELVEB_NOTIFY_ADM_COL_CREATED_BY'), 'default' => true],
    ['id' => 'SOURCE', 'content' => Loc::getMessage('BELVEB_NOTIFY_ADM_COL_SOURCE'), 'default' => true],
    ['id' => 'CREATED_AT', 'content' => Loc::getMessage('BELVEB_NOTIFY_ADM_COL_CREATED'), 'sort' => 'CREATED_AT', 'default' => true],
    ['id' => 'EXPIRES_AT', 'content' => Loc::getMessage('BELVEB_NOTIFY_ADM_COL_EXPIRES'), 'default' => true],
    ['id' => 'RECIPIENTS', 'content' => Loc::getMessage('BELVEB_NOTIFY_ADM_COL_RECIPIENTS'), 'default' => true],
    ['id' => 'READ', 'content' => Loc::getMessage('BELVEB_NOTIFY_ADM_COL_READ'), 'default' => true],
    ['id' => 'HIDDEN', 'content' => Loc::getMessage('BELVEB_NOTIFY_ADM_COL_HIDDEN'), 'default' => true],
]);

if ($ready) {
    $nav = $lAdmin->getPageNavigation('belveb-notify-nav');
    $pageSize = (int) $nav->getPageSize();
    if ($pageSize < 1) {
        $pageSize = 20;
    }
    if ($pageSize > 200) {
        $pageSize = 200;
    }
    $offset = (int) $nav->getOffset();
    if ($offset < 0) {
        $offset = 0;
    }
    try {
        $listed = NotificationService::messages($serviceFilter, $offset, $pageSize, $sortBy, $sortDir);
    } catch (NotifyException) {
        $listed = ['items' => [], 'total' => 0];
    }
    $nav->setRecordCount((int) $listed['total']);
    if (method_exists($lAdmin, 'setNavigation')) {
        $lAdmin->setNavigation($nav, Loc::getMessage('BELVEB_NOTIFY_ADM_NAV'), false);
    }

    $pageIds = array_map(static fn (array $item): int => (int) $item['id'], $listed['items']);
    $stats = $pageIds === [] ? [] : NotificationService::stats($pageIds);
    $userIds = [];
    foreach ($listed['items'] as $item) {
        if ($item['authorId'] !== null) {
            $userIds[] = (int) $item['authorId'];
        }
        if ($item['createdBy'] !== null) {
            $userIds[] = (int) $item['createdBy'];
        }
    }
    $users = [];
    if ($userIds !== []) {
        $rows = UserTable::getList([
            'filter' => ['@ID' => array_values(array_unique($userIds))],
            'select' => ['ID', 'LOGIN', 'NAME', 'LAST_NAME', 'SECOND_NAME'],
        ]);
        while ($row = $rows->fetch()) {
            $users[(int) $row['ID']] = $row;
        }
    }

    $now = time();
    foreach ($listed['items'] as $item) {
        $id = (int) $item['id'];
        $viewUrl = 'belveb_notify_view.php?lang=' . LANGUAGE_ID . '&ID=' . $id;
        $row = $lAdmin->AddRow($id, $item, $viewUrl);
        $row->AddViewField('ID', '<a href="' . htmlspecialcharsbx($viewUrl) . '">' . $id . '</a>');
        $row->AddViewField('TYPE', htmlspecialcharsbx(AdminView::typeName((string) $item['type'])));
        $row->AddViewField('TITLE', htmlspecialcharsbx(AdminView::summary($item)));
        $row->AddViewField('AUDIENCE', htmlspecialcharsbx(AdminView::audienceName((string) $item['audience'])));
        $row->AddViewField('AUTHOR', $userHtml($item['authorId'], $users, 'BELVEB_NOTIFY_ADM_AUTHOR_ADMIN'));
        $row->AddViewField('CREATED_BY', $userHtml($item['createdBy'], $users, 'BELVEB_NOTIFY_ADM_CREATED_SYSTEM'));
        $row->AddViewField('SOURCE', htmlspecialcharsbx(AdminView::sourceName($item['sourceType'], $item['sourceId'])));
        $row->AddViewField('CREATED_AT', htmlspecialcharsbx(AdminView::formatDateTime($item['createdAt'] ?? null)));
        $expires = $item['expiresAt'] ?? null;
        if ($expires instanceof DateTime) {
            $expiresText = $expires->format('d.m.Y H:i');
            if ($expires->getTimestamp() < $now) {
                $expiresText .= ' (' . Loc::getMessage('BELVEB_NOTIFY_ADM_EXPIRED') . ')';
            }
        } else {
            $expiresText = '—';
        }
        $row->AddViewField('EXPIRES_AT', htmlspecialcharsbx($expiresText));
        $st = $stats[$id] ?? ['total' => 0, 'read' => 0, 'hidden' => 0];
        $total = (int) $st['total'];
        $read = (int) $st['read'];
        $pct = $total > 0 ? (int) round($read * 100 / $total) : 0;
        $readText = $total > 0
            ? number_format($read, 0, '.', ' ') . ' (' . $pct . ' %)'
            : (string) $read;
        $row->AddViewField('RECIPIENTS', (string) $total);
        $row->AddViewField('READ', htmlspecialcharsbx($readText));
        $row->AddViewField('HIDDEN', (string) (int) $st['hidden']);

        $actions = [
            [
                'ICON' => 'view',
                'TEXT' => Loc::getMessage('BELVEB_NOTIFY_ADM_VIEW'),
                'LINK' => $viewUrl,
                'DEFAULT' => true,
            ],
        ];
        if ($item['type'] === 'urgent') {
            $actions[] = [
                'TEXT' => Loc::getMessage('BELVEB_NOTIFY_ADM_COPY'),
                'LINK' => 'belveb_notify_edit.php?lang=' . LANGUAGE_ID . '&COPY_ID=' . $id,
            ];
        }
        $confirm = CUtil::JSEscape((string) Loc::getMessage('BELVEB_NOTIFY_ADM_DELETE_CONFIRM'));
        $actions[] = [
            'ICON' => 'delete',
            'TEXT' => Loc::getMessage('BELVEB_NOTIFY_ADM_DELETE'),
            'ACTION' => "if(confirm('{$confirm}')) " . $lAdmin->ActionDoGroup($id, 'delete'),
        ];
        $row->AddActions($actions);
    }
}

$lAdmin->AddGroupActionTable(['delete' => true]);
$lAdmin->AddAdminContextMenu([
    [
        'TEXT' => Loc::getMessage('BELVEB_NOTIFY_ADM_CREATE'),
        'LINK' => 'belveb_notify_edit.php?lang=' . LANGUAGE_ID,
        'TITLE' => Loc::getMessage('BELVEB_NOTIFY_ADM_CREATE'),
        'ICON' => 'btn_new',
    ],
]);
$lAdmin->CheckListMode();

$APPLICATION->SetTitle(Loc::getMessage('BELVEB_NOTIFY_ADM_LIST_TITLE'));
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_after.php';

if (!$ready) {
    CAdminMessage::ShowMessage([
        'TYPE' => 'ERROR',
        'MESSAGE' => Loc::getMessage('BELVEB_NOTIFY_ADM_ERR_STORAGE'),
    ]);
}
if ($deletedCount !== null) {
    CAdminMessage::ShowMessage([
        'TYPE' => 'OK',
        'MESSAGE' => Loc::getMessage('BELVEB_NOTIFY_ADM_DELETED', ['#N#' => (string) $deletedCount]),
    ]);
}
if (isset($_GET['gone'])) {
    CAdminMessage::ShowMessage([
        'TYPE' => 'OK',
        'MESSAGE' => Loc::getMessage('BELVEB_NOTIFY_ADM_DELETED_ONE'),
    ]);
}

if ($ready) {
    $lAdmin->DisplayFilter($filterFields);
    $lAdmin->DisplayList(['SHOW_COUNT_HTML' => true]);
}

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin.php';
