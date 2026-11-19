<?php

require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_before.php';

use Belveb\Notify\Access;
use Belveb\Notify\AdminLog;
use Belveb\Notify\AdminView;
use Belveb\Notify\NotificationService;
use Belveb\Notify\NotifyException;
use Belveb\Notify\Type\TypeRegistry;
use Belveb\NotifyInstaller;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Type\DateTime;
use Bitrix\Main\UserTable;

Loc::loadMessages(__FILE__);
Access::requirePage();

$id = (int) ($_REQUEST['ID'] ?? 0);
$ready = NotifyInstaller::tableReady();
$message = null;
$stats = ['total' => 0, 'read' => 0, 'hidden' => 0];

if ($ready && $id > 0) {
    try {
        $message = NotificationService::message($id);
    } catch (NotifyException) {
        $message = null;
    }
}

if ($message !== null && ($_POST['action'] ?? '') === 'delete') {
    if (!check_bitrix_sessid() || !Access::canManage()) {
        $APPLICATION->AuthForm((string) Loc::getMessage('ACCESS_DENIED'));
    }
    $stats = NotificationService::stats([$id])[$id] ?? $stats;
    NotificationService::delete($id);
    AdminLog::deleted($message, $stats);
    LocalRedirect('belveb_notify_list.php?lang=' . LANGUAGE_ID . '&gone=Y');
}

if ($message !== null) {
    $stats = NotificationService::stats([$id])[$id] ?? $stats;
}

$APPLICATION->SetTitle($message !== null
    ? Loc::getMessage('BELVEB_NOTIFY_ADM_VIEW_TITLE', ['#ID#' => (string) $id])
    : Loc::getMessage('BELVEB_NOTIFY_ADM_NOT_FOUND'));

$sTableID = 'tbl_belveb_notify_rcpt';
$oSort = new CAdminUiSorting($sTableID, 'USER_ID', 'asc');
$lAdmin = new CAdminUiList($sTableID, $oSort);
$filterFields = [
    [
        'id' => 'STATUS',
        'name' => Loc::getMessage('BELVEB_NOTIFY_ADM_RCPT_STATUS'),
        'type' => 'list',
        'items' => [
            'all' => Loc::getMessage('BELVEB_NOTIFY_ADM_RCPT_ALL'),
            'read' => Loc::getMessage('BELVEB_NOTIFY_ADM_RCPT_READ'),
            'unread' => Loc::getMessage('BELVEB_NOTIFY_ADM_RCPT_UNREAD'),
            'hidden' => Loc::getMessage('BELVEB_NOTIFY_ADM_RCPT_HIDDEN'),
        ],
        'filterable' => '',
        'default' => true,
    ],
];
$filterValues = [];
$lAdmin->AddFilter($filterFields, $filterValues);
$status = (string) ($filterValues['STATUS'] ?? 'all');
if (!in_array($status, ['all', 'read', 'unread', 'hidden'], true)) {
    $status = 'all';
}

$lAdmin->AddHeaders([
    ['id' => 'USER_ID', 'content' => Loc::getMessage('BELVEB_NOTIFY_ADM_COL_USER'), 'default' => true],
    ['id' => 'NAME', 'content' => Loc::getMessage('BELVEB_NOTIFY_ADM_COL_NAME'), 'default' => true],
    ['id' => 'IS_READ', 'content' => Loc::getMessage('BELVEB_NOTIFY_ADM_COL_IS_READ'), 'default' => true],
    ['id' => 'READ_AT', 'content' => Loc::getMessage('BELVEB_NOTIFY_ADM_COL_READ_AT'), 'default' => true],
    ['id' => 'IS_HIDDEN', 'content' => Loc::getMessage('BELVEB_NOTIFY_ADM_COL_IS_HIDDEN'), 'default' => true],
    ['id' => 'HIDDEN_AT', 'content' => Loc::getMessage('BELVEB_NOTIFY_ADM_COL_HIDDEN_AT'), 'default' => true],
]);

if ($message !== null) {
    $nav = $lAdmin->getPageNavigation('belveb-notify-rcpt-nav');
    $pageSize = (int) $nav->getPageSize();
    if ($pageSize < 1) {
        $pageSize = 50;
    }
    if ($pageSize > 200) {
        $pageSize = 200;
    }
    $offset = (int) $nav->getOffset();
    if ($offset < 0) {
        $offset = 0;
    }
    $listed = NotificationService::recipientList($id, ['status' => $status], $offset, $pageSize);
    $nav->setRecordCount((int) $listed['total']);
    if (method_exists($lAdmin, 'setNavigation')) {
        $lAdmin->setNavigation($nav, Loc::getMessage('BELVEB_NOTIFY_ADM_RCPT_TITLE'), false);
    }
    foreach ($listed['items'] as $item) {
        $userId = (int) $item['userId'];
        $row = $lAdmin->AddRow($userId, $item);
        $row->AddViewField(
            'USER_ID',
            '<a href="user_edit.php?lang=' . LANGUAGE_ID . '&ID=' . $userId . '">' . $userId . '</a>'
        );
        if (!$item['exists']) {
            $name = Loc::getMessage('BELVEB_NOTIFY_ADM_USER_DELETED', ['#ID#' => (string) $userId]);
        } else {
            $name = trim($item['name'] . ' [' . $item['login'] . ']');
            if (!$item['active']) {
                $name .= ' (' . Loc::getMessage('BELVEB_NOTIFY_ADM_INACTIVE') . ')';
            }
        }
        $row->AddViewField('NAME', htmlspecialcharsbx((string) $name));
        $row->AddViewField('IS_READ', $item['isRead'] ? Loc::getMessage('BELVEB_NOTIFY_ADM_YES') : Loc::getMessage('BELVEB_NOTIFY_ADM_NO'));
        $row->AddViewField('READ_AT', htmlspecialcharsbx(AdminView::formatDateTime($item['readAt'])));
        $row->AddViewField('IS_HIDDEN', $item['isHidden'] ? Loc::getMessage('BELVEB_NOTIFY_ADM_YES') : Loc::getMessage('BELVEB_NOTIFY_ADM_NO'));
        $row->AddViewField('HIDDEN_AT', htmlspecialcharsbx(AdminView::formatDateTime($item['hiddenAt'])));
    }
}

$lAdmin->CheckListMode();

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_after.php';

if (!$ready) {
    CAdminMessage::ShowMessage([
        'TYPE' => 'ERROR',
        'MESSAGE' => Loc::getMessage('BELVEB_NOTIFY_ADM_ERR_STORAGE'),
    ]);
    require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin.php';
    return;
}

if ($message === null) {
    CAdminMessage::ShowMessage([
        'TYPE' => 'ERROR',
        'MESSAGE' => Loc::getMessage('BELVEB_NOTIFY_ADM_NOT_FOUND'),
    ]);
    echo '<p><a href="belveb_notify_list.php?lang=' . LANGUAGE_ID . '">'
        . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_NOTIFY_ADM_TO_LIST')) . '</a></p>';
    require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin.php';
    return;
}

if (($_GET['duplicate'] ?? '') === 'Y') {
    CAdminMessage::ShowMessage([
        'TYPE' => 'OK',
        'MESSAGE' => Loc::getMessage('BELVEB_NOTIFY_ADM_DUPLICATE'),
    ]);
} elseif (isset($_GET['sent'])) {
    CAdminMessage::ShowMessage([
        'TYPE' => 'OK',
        'MESSAGE' => Loc::getMessage('BELVEB_NOTIFY_ADM_SENT', ['#N#' => (string) (int) $_GET['sent']]),
    ]);
}

$confirm = CUtil::JSEscape((string) Loc::getMessage('BELVEB_NOTIFY_ADM_DELETE_CONFIRM', [
    '#N#' => (string) (int) $stats['total'],
]));
$menu = [
    [
        'TEXT' => Loc::getMessage('BELVEB_NOTIFY_ADM_TO_LIST'),
        'LINK' => 'belveb_notify_list.php?lang=' . LANGUAGE_ID,
        'ICON' => 'btn_list',
    ],
];
if ($message['type'] === 'urgent') {
    $menu[] = [
        'TEXT' => Loc::getMessage('BELVEB_NOTIFY_ADM_COPY'),
        'LINK' => 'belveb_notify_edit.php?lang=' . LANGUAGE_ID . '&COPY_ID=' . $id,
    ];
}
$menu[] = [
    'TEXT' => Loc::getMessage('BELVEB_NOTIFY_ADM_DELETE'),
    'LINK' => "javascript:if(confirm('{$confirm}')){document.getElementById('belveb-notify-delete').submit();}",
    'ICON' => 'btn_delete',
];
$context = new CAdminContextMenu($menu);
$context->Show();

$users = [];
$userIds = array_filter([(int) ($message['authorId'] ?? 0), (int) ($message['createdBy'] ?? 0)]);
if ($userIds !== []) {
    $rows = UserTable::getList([
        'filter' => ['@ID' => $userIds],
        'select' => ['ID', 'LOGIN', 'NAME', 'LAST_NAME', 'SECOND_NAME'],
    ]);
    while ($row = $rows->fetch()) {
        $users[(int) $row['ID']] = $row;
    }
}

$authorHtml = static function (?int $userId, array $users, string $emptyKey): string {
    $label = htmlspecialcharsbx(AdminView::userLabel($userId, $users, $emptyKey));
    if ($userId === null || $userId < 1 || !isset($users[$userId])) {
        return $label;
    }

    return '<a href="user_edit.php?lang=' . LANGUAGE_ID . '&ID=' . $userId . '">' . $label . '</a>';
};

echo '<table class="adm-detail-content-table edit-table"><tbody>';
$field = static function (string $label, string $value): void {
    echo '<tr><td class="adm-detail-content-cell-l" width="40%">' . htmlspecialcharsbx($label)
        . '</td><td class="adm-detail-content-cell-r">' . $value . '</td></tr>';
};
$field(Loc::getMessage('BELVEB_NOTIFY_ADM_FIELD_ID'), (string) $message['id']);
$field(Loc::getMessage('BELVEB_NOTIFY_ADM_FIELD_TYPE'), htmlspecialcharsbx(AdminView::typeName((string) $message['type'])));
$field(Loc::getMessage('BELVEB_NOTIFY_ADM_FIELD_TITLE'), htmlspecialcharsbx(AdminView::summary($message)));
$field(Loc::getMessage('BELVEB_NOTIFY_ADM_FIELD_AUDIENCE'), htmlspecialcharsbx(AdminView::audienceName((string) $message['audience'])));
$field(Loc::getMessage('BELVEB_NOTIFY_ADM_FIELD_AUTHOR'), $authorHtml($message['authorId'], $users, 'BELVEB_NOTIFY_ADM_AUTHOR_ADMIN'));
$field(Loc::getMessage('BELVEB_NOTIFY_ADM_FIELD_CREATED_BY'), $authorHtml($message['createdBy'], $users, 'BELVEB_NOTIFY_ADM_CREATED_SYSTEM'));
$field(Loc::getMessage('BELVEB_NOTIFY_ADM_FIELD_SOURCE'), htmlspecialcharsbx(AdminView::sourceName($message['sourceType'], $message['sourceId'])));
$field(Loc::getMessage('BELVEB_NOTIFY_ADM_FIELD_CREATED'), htmlspecialcharsbx(AdminView::formatDateTime($message['createdAt'])));
$field(Loc::getMessage('BELVEB_NOTIFY_ADM_FIELD_EXPIRES'), htmlspecialcharsbx(AdminView::formatDateTime($message['expiresAt'])));
if (($message['sourceType'] ?? '') !== 'admin' && ($message['dedupKey'] ?? '') !== '') {
    echo '<tr><td class="adm-detail-content-cell-l">' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_NOTIFY_ADM_FIELD_DEDUP'))
        . '</td><td class="adm-detail-content-cell-r"><small>' . htmlspecialcharsbx((string) $message['dedupKey']) . '</small></td></tr>';
}
echo '</tbody></table>';

echo '<div class="adm-detail-content" style="padding:16px;">';
if ($message['type'] === 'urgent') {
    echo $message['body'];
} elseif ($message['type'] === 'birthday') {
    echo nl2br(htmlspecialcharsbx((string) $message['body']));
    $sticker = (string) ($message['payload']['stickerSrc'] ?? '');
    if ($sticker !== '') {
        echo '<p><img src="' . htmlspecialcharsbx($sticker) . '" alt=""></p>';
    }
} elseif ($message['type'] === 'meeting') {
    $type = TypeRegistry::get('meeting');
    $view = $type !== null ? $type->view($message, []) : [];
    $kindCode = (string) ($view['kind'] ?? 'invite');
    $kindKey = 'BELVEB_NOTIFY_ADM_KIND_' . strtoupper($kindCode);
    $kind = Loc::getMessage($kindKey);
    if (!is_string($kind) || $kind === '') {
        $kind = $kindCode;
    }
    echo htmlspecialcharsbx((string) Loc::getMessage('BELVEB_NOTIFY_ADM_MEETING', [
        '#ROOM#' => (string) ($view['room'] ?? ''),
        '#DATE#' => (string) ($view['dateText'] ?? $view['date'] ?? ''),
        '#TIME#' => (string) ($view['time'] ?? ''),
        '#N#' => (string) (int) ($message['payload']['participantsTotal'] ?? 0),
        '#KIND#' => $kind,
    ]));
    echo '<p>' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_NOTIFY_ADM_MEETING_BOOKING', [
        '#ID#' => (string) (int) ($message['payload']['bookingId'] ?? 0),
    ])) . '</p>';
}
echo '</div>';

$total = (int) $stats['total'];
$read = (int) $stats['read'];
$pct = $total > 0 ? (int) round($read * 100 / $total) : 0;
echo '<table class="adm-detail-content-table edit-table"><tbody>';
$field(Loc::getMessage('BELVEB_NOTIFY_ADM_STAT_GOT'), (string) $total);
$field(Loc::getMessage('BELVEB_NOTIFY_ADM_STAT_READ'), $read . ($total > 0 ? ' (' . $pct . ' %)' : ''));
$field(Loc::getMessage('BELVEB_NOTIFY_ADM_STAT_UNREAD'), (string) ($total - $read));
$field(Loc::getMessage('BELVEB_NOTIFY_ADM_STAT_HIDDEN'), (string) (int) $stats['hidden']);
if ($total !== (int) $message['recipients']) {
    echo '<tr><td></td><td>' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_NOTIFY_ADM_STAT_STORED', [
        '#N#' => (string) (int) $message['recipients'],
    ])) . '</td></tr>';
}
echo '</tbody></table>';

echo '<h3>' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_NOTIFY_ADM_RCPT_TITLE')) . '</h3>';
$lAdmin->DisplayFilter($filterFields);
$lAdmin->DisplayList(['SHOW_COUNT_HTML' => true]);

echo '<form method="post" id="belveb-notify-delete" action="'
    . htmlspecialcharsbx($APPLICATION->GetCurPage() . '?lang=' . LANGUAGE_ID . '&ID=' . $id) . '">';
echo bitrix_sessid_post();
echo '<input type="hidden" name="action" value="delete">';
echo '<input type="hidden" name="ID" value="' . $id . '">';
echo '</form>';

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin.php';
