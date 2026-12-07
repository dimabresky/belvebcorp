<?php

require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_before.php';

use Belveb\Awards\Access;
use Belveb\Awards\AdminQuery;
use Belveb\Awards\AdminView;
use Belveb\Awards\AwardsException;
use Belveb\Awards\AwardService;
use Belveb\Awards\AwardTable;
use Belveb\Awards\Categories;
use Belveb\AwardsInstaller;
use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Type\Date;
use Bitrix\Main\UserTable;

Loc::loadMessages(__FILE__);
Loc::loadMessages($_SERVER['DOCUMENT_ROOT'] . '/local/php_interface/include/classes/Awards/AdminView.php');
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

$sTableID = 'tbl_belveb_awards';
$oSort = new CAdminUiSorting($sTableID, 'AWARDED_AT', 'desc');
$lAdmin = new CAdminUiList($sTableID, $oSort);

$ready = AwardsInstaller::tableReady() && Categories::iblockId() !== null;
$categoryItems = ['' => Loc::getMessage('BELVEB_AWARDS_ADM_ALL')];
$statusItems = ['' => Loc::getMessage('BELVEB_AWARDS_ADM_ALL')];
$yearItems = ['' => Loc::getMessage('BELVEB_AWARDS_ADM_ALL')];
if ($ready) {
    foreach (Categories::all(false) as $category) {
        $label = (string) $category['name'];
        if ($category['active'] !== true) {
            $label .= ' ' . Loc::getMessage('BELVEB_AWARDS_INACTIVE');
        }
        $categoryItems[(string) $category['id']] = $label;
    }
    $categoryItems['-1'] = Loc::getMessage('BELVEB_AWARDS_ADM_CATEGORY_DELETED');
    foreach (AwardTable::STATUSES as $status) {
        $statusItems[$status] = AdminView::statusName($status);
    }
    foreach (AdminQuery::years() as $year) {
        $yearItems[(string) $year] = (string) $year;
    }
}
$dismissedItems = [
    '' => Loc::getMessage('BELVEB_AWARDS_ADM_ALL'),
    'Y' => Loc::getMessage('BELVEB_AWARDS_ADM_DISMISSED_ONLY'),
    'N' => Loc::getMessage('BELVEB_AWARDS_ADM_DISMISSED_NONE'),
];

$filterFields = [
    [
        'id' => 'TYPE_ID',
        'name' => Loc::getMessage('BELVEB_AWARDS_ADM_FILTER_CATEGORY'),
        'type' => 'list',
        'items' => $categoryItems,
        'filterable' => '',
    ],
    [
        'id' => 'STATUS',
        'name' => Loc::getMessage('BELVEB_AWARDS_ADM_FILTER_STATUS'),
        'type' => 'list',
        'items' => $statusItems,
        'filterable' => '',
    ],
    [
        'id' => 'AWARD_YEAR',
        'name' => Loc::getMessage('BELVEB_AWARDS_ADM_FILTER_YEAR'),
        'type' => 'list',
        'items' => $yearItems,
        'filterable' => '',
    ],
    [
        'id' => 'EMPLOYEE',
        'name' => Loc::getMessage('BELVEB_AWARDS_ADM_FILTER_EMPLOYEE'),
        'filterable' => '',
        'quickSearch' => '',
        'default' => true,
    ],
    [
        'id' => 'AWARDED_AT',
        'name' => Loc::getMessage('BELVEB_AWARDS_ADM_FILTER_DATE'),
        'type' => 'date',
    ],
    [
        'id' => 'BATCH_ID',
        'name' => Loc::getMessage('BELVEB_AWARDS_ADM_FILTER_BATCH'),
        'filterable' => '',
        'default' => true,
    ],
    [
        'id' => 'DISMISSED',
        'name' => Loc::getMessage('BELVEB_AWARDS_ADM_FILTER_DISMISSED'),
        'type' => 'list',
        'items' => $dismissedItems,
        'filterable' => '',
    ],
];
$filterValues = [];
$lAdmin->AddFilter($filterFields, $filterValues);

$serviceFilter = [];
$typeId = (string) ($filterValues['TYPE_ID'] ?? '');
if ($typeId === '-1') {
    $serviceFilter['typeId'] = -1;
} elseif (isset($categoryItems[$typeId]) && (int) $typeId > 0) {
    $serviceFilter['typeId'] = (int) $typeId;
}
$status = (string) ($filterValues['STATUS'] ?? '');
if (isset($statusItems[$status]) && $status !== '') {
    $serviceFilter['status'] = $status;
}
$year = (string) ($filterValues['AWARD_YEAR'] ?? '');
if (isset($yearItems[$year]) && (int) $year > 0) {
    $serviceFilter['year'] = (int) $year;
}
$employee = trim((string) ($filterValues['EMPLOYEE'] ?? ''));
if ($employee !== '') {
    $serviceFilter['employee'] = $employee;
}
$awardedFrom = $parseDate(
    $filterValues['>=AWARDED_AT']
    ?? $filterValues['>AWARDED_AT']
    ?? $filterValues['AWARDED_AT_from']
    ?? null
);
if ($awardedFrom !== null) {
    $serviceFilter['awardedFrom'] = $awardedFrom;
}
$awardedTo = $parseDate(
    $filterValues['<=AWARDED_AT']
    ?? $filterValues['<AWARDED_AT']
    ?? $filterValues['AWARDED_AT_to']
    ?? null
);
if ($awardedTo !== null) {
    $serviceFilter['awardedTo'] = $awardedTo;
}
$batchId = strtolower(trim((string) ($filterValues['BATCH_ID'] ?? '')));
$batchQuery = strtolower(trim((string) ($_GET['batch'] ?? '')));
if ($batchId === '' && preg_match('/^[a-f0-9]{32}$/', $batchQuery) === 1) {
    $batchId = $batchQuery;
}
if (preg_match('/^[a-f0-9]{8,32}$/', $batchId) === 1) {
    $serviceFilter['batchId'] = $batchId;
}
$dismissed = (string) ($filterValues['DISMISSED'] ?? '');
if ($dismissed === 'Y' || $dismissed === 'N') {
    $serviceFilter['dismissed'] = $dismissed;
}

$notice = '';
$noticeType = '';
if ($ready) {
    $groupIds = $lAdmin->GroupAction();
    if (is_array($groupIds) && check_bitrix_sessid() && Access::canManage()) {
        $action = (string) ($_REQUEST['action'] ?? $_REQUEST['action_button'] ?? '');
        if (in_array($action, ['publish', 'unpublish', 'delete'], true)) {
            if ($action === 'delete' && !Access::canDelete()) {
                $notice = AdminView::errorText(new AwardsException('access'));
                $noticeType = 'ERROR';
            } else {
                $forAll = (($_REQUEST['action_target'] ?? '') === 'selected')
                    || (($_REQUEST['action_all_rows_' . $sTableID] ?? '') === 'Y');
                $ids = [];
                $tooMany = false;
                if ($forAll) {
                    $offset = 0;
                    do {
                        $chunk = AdminQuery::ids($serviceFilter, $offset, 100);
                        foreach ($chunk as $id) {
                            $ids[] = $id;
                        }
                        $offset += 100;
                        if (count($ids) > 1000) {
                            $tooMany = true;
                            break;
                        }
                    } while (count($chunk) === 100);
                } else {
                    foreach ($groupIds as $id) {
                        $id = (int) $id;
                        if ($id > 0) {
                            $ids[] = $id;
                        }
                    }
                }
                if ($tooMany) {
                    $notice = (string) Loc::getMessage('BELVEB_AWARDS_ADM_NARROW');
                    $noticeType = 'ERROR';
                } else {
                    $actorId = (int) CurrentUser::get()->getId();
                    $done = 0;
                    $skipped = 0;
                    foreach ($ids as $id) {
                        try {
                            if ($action === 'publish') {
                                AwardService::publish($id, $actorId);
                            } elseif ($action === 'unpublish') {
                                AwardService::unpublish($id, $actorId);
                            } else {
                                AwardService::delete($id, $actorId);
                            }
                            $done++;
                        } catch (AwardsException) {
                            $skipped++;
                        } catch (\Throwable $exception) {
                            \AddMessage2Log($exception->getMessage(), 'belveb.awards');
                            $skipped++;
                        }
                    }
                    LocalRedirect($APPLICATION->GetCurPageParam(
                        'done=' . $done . '&skipped=' . $skipped . '&op=' . rawurlencode($action),
                        ['done', 'skipped', 'op', 'action', 'action_button']
                    ));
                }
            }
        }
    }
}

global $by, $order;
$sortBy = in_array((string) $by, ['ID', 'AWARDED_AT', 'AWARD_YEAR', 'SNAP_FULL_NAME', 'STATUS', 'PUBLISHED_AT', 'TYPE_ID', 'CREATED_AT'], true)
    ? (string) $by
    : 'AWARDED_AT';
$sortDir = strtoupper((string) $order) === 'ASC' ? 'ASC' : 'DESC';

$lAdmin->AddHeaders([
    ['id' => 'ID', 'content' => Loc::getMessage('BELVEB_AWARDS_ADM_COL_ID'), 'sort' => 'ID', 'default' => true],
    ['id' => 'PHOTO', 'content' => Loc::getMessage('BELVEB_AWARDS_ADM_COL_PHOTO'), 'default' => true],
    ['id' => 'SNAP_FULL_NAME', 'content' => Loc::getMessage('BELVEB_AWARDS_ADM_COL_EMPLOYEE'), 'sort' => 'SNAP_FULL_NAME', 'default' => true],
    ['id' => 'SNAP_TAB_NUMBER', 'content' => Loc::getMessage('BELVEB_AWARDS_ADM_COL_TAB'), 'default' => true],
    ['id' => 'TYPE', 'content' => Loc::getMessage('BELVEB_AWARDS_ADM_COL_CATEGORY'), 'sort' => 'TYPE_ID', 'default' => true],
    ['id' => 'BADGE', 'content' => Loc::getMessage('BELVEB_AWARDS_ADM_COL_BADGE'), 'default' => false],
    ['id' => 'AWARDED_AT', 'content' => Loc::getMessage('BELVEB_AWARDS_ADM_COL_DATE'), 'sort' => 'AWARDED_AT', 'default' => true],
    ['id' => 'AWARD_YEAR', 'content' => Loc::getMessage('BELVEB_AWARDS_ADM_COL_YEAR'), 'sort' => 'AWARD_YEAR', 'default' => false],
    ['id' => 'STATUS', 'content' => Loc::getMessage('BELVEB_AWARDS_ADM_COL_STATUS'), 'sort' => 'STATUS', 'default' => true],
    ['id' => 'PUBLISHED_AT', 'content' => Loc::getMessage('BELVEB_AWARDS_ADM_COL_PUBLISHED'), 'sort' => 'PUBLISHED_AT', 'default' => true],
    ['id' => 'BATCH', 'content' => Loc::getMessage('BELVEB_AWARDS_ADM_COL_BATCH'), 'default' => true],
    ['id' => 'DISMISSED', 'content' => Loc::getMessage('BELVEB_AWARDS_ADM_COL_DISMISSED'), 'default' => true],
    ['id' => 'SCAN', 'content' => Loc::getMessage('BELVEB_AWARDS_ADM_COL_SCAN'), 'default' => false],
    ['id' => 'CREATED_BY', 'content' => Loc::getMessage('BELVEB_AWARDS_ADM_COL_AUTHOR'), 'default' => false],
    ['id' => 'CREATED_AT', 'content' => Loc::getMessage('BELVEB_AWARDS_ADM_COL_CREATED'), 'sort' => 'CREATED_AT', 'default' => false],
]);

$thumb = static function (int $fileId): string {
    if ($fileId < 1) {
        return '';
    }
    $resized = \CFile::ResizeImageGet($fileId, ['width' => 40, 'height' => 40], BX_RESIZE_IMAGE_EXACT, true);
    if (!is_array($resized) || (string) ($resized['src'] ?? '') === '') {
        return '';
    }

    return '<img src="' . htmlspecialcharsbx((string) $resized['src']) . '" width="40" height="40" alt="">';
};

if ($ready) {
    $nav = $lAdmin->getPageNavigation('belveb-awards-nav');
    $pageSize = (int) $nav->getPageSize();
    if ($pageSize < 1) {
        $pageSize = 20;
    }
    if ($pageSize > 200) {
        $pageSize = 200;
    }
    $offset = max(0, (int) $nav->getOffset());
    try {
        $listed = AdminQuery::list($serviceFilter, $offset, $pageSize, $sortBy, $sortDir);
    } catch (\Throwable $exception) {
        \AddMessage2Log($exception->getMessage(), 'belveb.awards');
        $listed = ['items' => [], 'total' => 0];
    }
    $nav->setRecordCount((int) $listed['total']);
    if (method_exists($lAdmin, 'setNavigation')) {
        $lAdmin->setNavigation($nav, Loc::getMessage('BELVEB_AWARDS_ADM_NAV'), false);
    }

    $authorIds = [];
    foreach ($listed['items'] as $item) {
        $authorId = (int) ($item['CREATED_BY'] ?? 0);
        if ($authorId > 0) {
            $authorIds[] = $authorId;
        }
    }
    $authors = [];
    if ($authorIds !== []) {
        $authorRows = UserTable::getList([
            'filter' => ['@ID' => array_values(array_unique($authorIds))],
            'select' => ['ID', 'LOGIN', 'NAME', 'LAST_NAME', 'SECOND_NAME'],
        ]);
        while ($author = $authorRows->fetch()) {
            $authors[(int) $author['ID']] = $author;
        }
    }
    $today = (new Date())->format('Y-m-d');
    foreach ($listed['items'] as $item) {
        $id = (int) $item['ID'];
        $editUrl = 'belveb_awards_edit.php?lang=' . LANGUAGE_ID . '&ID=' . $id;
        $row = $lAdmin->AddRow($id, $item, $editUrl);
        $row->AddViewField('ID', '<a href="' . htmlspecialcharsbx($editUrl) . '">' . $id . '</a>');
        $photoId = (int) ($item['PHOTO_ID'] ?? 0);
        if ($photoId < 1) {
            $photoId = (int) ($item['USER_PHOTO'] ?? 0);
        }
        $row->AddViewField('PHOTO', $thumb($photoId));
        $userId = (int) ($item['USER_ID'] ?? 0);
        $name = htmlspecialcharsbx((string) ($item['SNAP_FULL_NAME'] ?? ''));
        if ($userId > 0) {
            $name = '<a href="user_edit.php?lang=' . LANGUAGE_ID . '&ID=' . $userId . '">' . $name . '</a>';
        }
        $row->AddViewField('SNAP_FULL_NAME', $name);
        $row->AddViewField('SNAP_TAB_NUMBER', htmlspecialcharsbx((string) ($item['SNAP_TAB_NUMBER'] ?? '')));

        $categoryId = (int) ($item['CAT_ID'] ?? 0);
        if ($categoryId < 1) {
            $categoryHtml = '<span style="color:#888">' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_AWARDS_DELETED_CATEGORY')) . '</span>';
        } else {
            $categoryHtml = htmlspecialcharsbx((string) ($item['CAT_NAME'] ?? ''));
            if ((string) ($item['CAT_ACTIVE'] ?? '') !== 'Y') {
                $categoryHtml .= ' <span style="color:#888">' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_AWARDS_INACTIVE')) . '</span>';
            }
        }
        $row->AddViewField('TYPE', $categoryHtml);
        $category = Categories::byId((int) ($item['TYPE_ID'] ?? 0));
        $badge = $category === null
            ? trim((string) ($item['BADGE_TEXT'] ?? ''))
            : Categories::badge($category, (string) ($item['BADGE_TEXT'] ?? ''));
        $row->AddViewField('BADGE', htmlspecialcharsbx($badge));
        $row->AddViewField('AWARDED_AT', htmlspecialcharsbx(AdminView::formatDate($item['AWARDED_AT'] ?? null)));
        $row->AddViewField('AWARD_YEAR', (string) (int) ($item['AWARD_YEAR'] ?? 0));
        $row->AddViewField('STATUS', htmlspecialcharsbx(AdminView::statusName((string) ($item['STATUS'] ?? ''))));
        $row->AddViewField('PUBLISHED_AT', htmlspecialcharsbx(AdminView::formatDateTime($item['PUBLISHED_AT'] ?? null)));

        $batch = (string) ($item['BATCH_ID'] ?? '');
        if (preg_match('/^[a-f0-9]{32}$/', $batch) === 1) {
            $batchUrl = 'belveb_awards_list.php?lang=' . LANGUAGE_ID . '&batch=' . $batch;
            $row->AddViewField('BATCH', '<a href="' . htmlspecialcharsbx($batchUrl) . '">' . htmlspecialcharsbx(substr($batch, 0, 8)) . '</a>');
        } else {
            $row->AddViewField('BATCH', htmlspecialcharsbx((string) Loc::getMessage('BELVEB_AWARDS_DASH')));
        }

        $isDismissed = (string) ($item['USER_ACTIVE'] ?? '') !== 'Y';
        $dismissAt = $item['USER_DISMISS'] ?? null;
        if ($dismissAt instanceof Date && $dismissAt->format('Y-m-d') < $today) {
            $isDismissed = true;
        }
        if ($isDismissed) {
            $row->AddViewField('DISMISSED', '<span style="color:#c00">' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_AWARDS_YES')) . '</span>');
        } else {
            $row->AddViewField('DISMISSED', htmlspecialcharsbx((string) Loc::getMessage('BELVEB_AWARDS_DASH')));
        }

        $scanId = (int) ($item['SCAN_ID'] ?? 0);
        $awardId = (int) ($item['ID'] ?? 0);
        if ($scanId > 0 && $awardId > 0) {
            $scanHref = '/bitrix/services/main/ajax.php?' . http_build_query([
                'mode' => 'class',
                'c' => 'belveb:awards.my',
                'action' => 'scan',
                'id' => $awardId,
                'sessid' => bitrix_sessid(),
            ]);
            $row->AddViewField(
                'SCAN',
                '<a href="' . htmlspecialcharsbx($scanHref) . '">' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_AWARDS_SCAN_YES')) . '</a>'
            );
        } else {
            $row->AddViewField('SCAN', htmlspecialcharsbx((string) Loc::getMessage('BELVEB_AWARDS_DASH')));
        }

        $authorId = (int) ($item['CREATED_BY'] ?? 0);
        $author = $authors[$authorId] ?? null;
        if (is_array($author)) {
            $authorName = trim(
                (string) ($author['LAST_NAME'] ?? '')
                . ' ' . (string) ($author['NAME'] ?? '')
                . ' ' . (string) ($author['SECOND_NAME'] ?? '')
            );
            if ($authorName === '') {
                $authorName = (string) ($author['LOGIN'] ?? '');
            }
            $row->AddViewField(
                'CREATED_BY',
                '<a href="user_edit.php?lang=' . LANGUAGE_ID . '&ID=' . $authorId . '">' . htmlspecialcharsbx($authorName) . '</a>'
            );
        } else {
            $row->AddViewField('CREATED_BY', htmlspecialcharsbx((string) Loc::getMessage('BELVEB_AWARDS_DASH')));
        }
        $row->AddViewField('CREATED_AT', htmlspecialcharsbx(AdminView::formatDateTime($item['CREATED_AT'] ?? null)));

        $actions = [[
            'ICON' => 'edit',
            'TEXT' => Loc::getMessage('BELVEB_AWARDS_ADM_EDIT'),
            'LINK' => $editUrl,
            'DEFAULT' => true,
        ]];
        $itemStatus = (string) ($item['STATUS'] ?? '');
        if ($itemStatus === AwardTable::STATUS_DRAFT || $itemStatus === AwardTable::STATUS_UNPUBLISHED) {
            $actions[] = [
                'TEXT' => Loc::getMessage('BELVEB_AWARDS_ADM_PUBLISH'),
                'ACTION' => $lAdmin->ActionDoGroup($id, 'publish'),
            ];
        }
        if ($itemStatus === AwardTable::STATUS_PUBLISHED) {
            $actions[] = [
                'TEXT' => Loc::getMessage('BELVEB_AWARDS_ADM_UNPUBLISH'),
                'ACTION' => $lAdmin->ActionDoGroup($id, 'unpublish'),
            ];
        }
        if ($batch !== '') {
            $actions[] = [
                'TEXT' => Loc::getMessage('BELVEB_AWARDS_ADM_BATCH'),
                'LINK' => 'belveb_awards_list.php?lang=' . LANGUAGE_ID . '&batch=' . rawurlencode($batch),
            ];
        }
        if (Access::canDelete()) {
            $confirm = CUtil::JSEscape((string) Loc::getMessage('BELVEB_AWARDS_ADM_DELETE_CONFIRM', [
                '#NAME#' => (string) ($item['SNAP_FULL_NAME'] ?? ''),
            ]));
            $actions[] = [
                'ICON' => 'delete',
                'TEXT' => Loc::getMessage('BELVEB_AWARDS_ADM_DELETE'),
                'ACTION' => "if(confirm('{$confirm}')) " . $lAdmin->ActionDoGroup($id, 'delete'),
            ];
        }
        $row->AddActions($actions);
    }
}

$groupActions = [
    'publish' => Loc::getMessage('BELVEB_AWARDS_ADM_PUBLISH'),
    'unpublish' => Loc::getMessage('BELVEB_AWARDS_ADM_UNPUBLISH'),
];
if (Access::canDelete()) {
    $groupActions['delete'] = Loc::getMessage('BELVEB_AWARDS_ADM_DELETE_GROUP');
}
$lAdmin->AddGroupActionTable($groupActions);
$context = [[
    'TEXT' => Loc::getMessage('BELVEB_AWARDS_ADM_ADD'),
    'LINK' => 'belveb_awards_edit.php?lang=' . LANGUAGE_ID,
    'TITLE' => Loc::getMessage('BELVEB_AWARDS_ADM_ADD'),
    'ICON' => 'btn_new',
]];
$iblockId = Categories::iblockId();
if ($iblockId !== null) {
    $context[] = [
        'TEXT' => Loc::getMessage('BELVEB_AWARDS_ADM_CATEGORIES'),
        'LINK' => 'iblock_element_admin.php?IBLOCK_ID=' . $iblockId . '&type=belveb_awards&lang=' . LANGUAGE_ID,
    ];
}
$lAdmin->AddAdminContextMenu($context);
$lAdmin->CheckListMode();

$APPLICATION->SetTitle(Loc::getMessage('BELVEB_AWARDS_ADM_LIST_TITLE'));
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_after.php';

if (!$ready) {
    CAdminMessage::ShowMessage([
        'TYPE' => 'ERROR',
        'MESSAGE' => Loc::getMessage('BELVEB_AWARDS_ADM_STORAGE'),
    ]);
}
if ($notice !== '') {
    CAdminMessage::ShowMessage(['TYPE' => $noticeType !== '' ? $noticeType : 'OK', 'MESSAGE' => $notice]);
}
if (isset($_GET['done'])) {
    CAdminMessage::ShowMessage([
        'TYPE' => 'OK',
        'MESSAGE' => Loc::getMessage('BELVEB_AWARDS_ADM_DONE', [
            '#N#' => (string) (int) $_GET['done'],
            '#M#' => (string) (int) ($_GET['skipped'] ?? 0),
        ]),
    ]);
}
if (isset($_GET['deleted'])) {
    CAdminMessage::ShowMessage([
        'TYPE' => 'OK',
        'MESSAGE' => Loc::getMessage('BELVEB_AWARDS_ADM_DELETED'),
    ]);
}
if (isset($_GET['created'])) {
    CAdminMessage::ShowMessage([
        'TYPE' => 'OK',
        'MESSAGE' => Loc::getMessage('BELVEB_AWARDS_ADM_CREATED', [
            '#N#' => (string) (int) $_GET['created'],
            '#M#' => (string) (int) ($_GET['skipped'] ?? 0),
        ]),
    ]);
}
$batchKey = (string) ($serviceFilter['batchId'] ?? '');
$skippedRows = [];
if ($batchKey !== '' && isset($_SESSION['BELVEB_AWARDS_SKIPPED'][$batchKey]) && is_array($_SESSION['BELVEB_AWARDS_SKIPPED'][$batchKey])) {
    $skippedRows = $_SESSION['BELVEB_AWARDS_SKIPPED'][$batchKey];
    unset($_SESSION['BELVEB_AWARDS_SKIPPED'][$batchKey]);
}
if ($skippedRows !== []) {
    echo '<p>' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_AWARDS_ADM_SKIPPED_TITLE')) . '</p><table class="adm-list-table">';
    foreach (array_slice($skippedRows, 0, 100) as $skippedRow) {
        if (!is_array($skippedRow)) {
            continue;
        }
        $context = is_array($skippedRow['context'] ?? null) ? $skippedRow['context'] : [];
        if (!isset($context['NAME'])) {
            $context['NAME'] = (string) ($skippedRow['name'] ?? '');
        }
        $text = AdminView::errorText(new AwardsException((string) ($skippedRow['error'] ?? 'generic'), '', $context));
        echo '<tr><td>' . htmlspecialcharsbx((string) ($skippedRow['name'] ?? '')) . '</td><td>' . htmlspecialcharsbx($text) . '</td></tr>';
    }
    echo '</table>';
}

if ($ready) {
    $lAdmin->DisplayFilter($filterFields);
    $lAdmin->DisplayList(['SHOW_COUNT_HTML' => true]);
}

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin.php';
