<?php

require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_before.php';

use Belveb\Awards\Access;
use Belveb\Awards\AdminView;
use Belveb\Awards\AwardInput;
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
Loc::loadMessages($_SERVER['DOCUMENT_ROOT'] . '/local/php_interface/include/classes/Awards/AwardService.php');
Access::requirePage();

$parseDate = static function (string $raw): ?Date {
    $raw = trim($raw);
    if ($raw === '') {
        return null;
    }
    foreach (['d.m.Y', 'Y-m-d', 'd.m.Y H:i:s', 'Y-m-d H:i:s'] as $format) {
        try {
            return new Date($raw, $format);
        } catch (\Throwable) {
        }
    }

    return null;
};

$ready = AwardsInstaller::tableReady() && Categories::iblockId() !== null;
$id = (int) ($_REQUEST['ID'] ?? 0);
$record = null;
if ($ready && $id > 0) {
    try {
        $record = AwardService::get($id);
    } catch (\Throwable $exception) {
        \AddMessage2Log($exception->getMessage(), 'belveb.awards');
        $record = null;
    }
}
$missing = $id > 0 && $record === null;
$creating = $record === null && $id < 1;
$status = is_array($record) ? (string) $record['STATUS'] : '';
$draft = $creating || $status === AwardTable::STATUS_DRAFT;

$typeId = 0;
$userIds = [];
$dateRaw = $creating ? (new Date())->format('d.m.Y') : '';
$reason = '';
$badge = '';
$removePhoto = false;
$removeScan = false;
$errors = [];
$skipped = [];
if (is_array($record) && ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    $typeId = (int) $record['TYPE_ID'];
    $userIds = [(int) $record['USER_ID']];
    $awardedAt = $record['AWARDED_AT'] ?? null;
    $dateRaw = $awardedAt instanceof Date ? $awardedAt->format('d.m.Y') : '';
    $reason = (string) ($record['REASON'] ?? '');
    $badge = (string) ($record['BADGE_TEXT'] ?? '');
}

if ($ready && !$missing && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $typeId = (int) ($_POST['TYPE_ID'] ?? 0);
    $reason = (string) ($_POST['REASON'] ?? '');
    $badge = (string) ($_POST['BADGE_TEXT'] ?? '');
    $dateRaw = trim((string) ($_POST['AWARDED_AT'] ?? ''));
    $removePhoto = ($_POST['REMOVE_PHOTO'] ?? '') === 'Y';
    $removeScan = ($_POST['REMOVE_SCAN'] ?? '') === 'Y';
    $userIds = [];
    $postedUsers = $_POST['USER_IDS'] ?? [];
    if (is_array($postedUsers)) {
        foreach ($postedUsers as $raw) {
            $userId = (int) $raw;
            if ($userId > 0 && !in_array($userId, $userIds, true)) {
                $userIds[] = $userId;
            }
        }
    }
    $op = (string) ($_POST['op'] ?? 'save');
    $known = ['draft', 'save', 'save_publish', 'publish', 'unpublish', 'delete', 'refresh_snapshot'];
    if (!in_array($op, $known, true)) {
        $op = 'save';
    }
    if (!check_bitrix_sessid()) {
        $errors[] = (string) Loc::getMessage('BELVEB_AWARDS_ADM_SESSID');
    } elseif (!Access::canManage()) {
        $errors[] = AdminView::errorText(new AwardsException('access'));
    } elseif ($op === 'delete' && is_array($record)) {
        if (!Access::canDelete()) {
            $errors[] = AdminView::errorText(new AwardsException('access'));
        } else {
            try {
                AwardService::delete($id, (int) CurrentUser::get()->getId());
                LocalRedirect('belveb_awards_list.php?lang=' . LANGUAGE_ID . '&deleted=1');
            } catch (AwardsException $exception) {
                $errors[] = AdminView::errorText($exception);
            } catch (\Throwable $exception) {
                \AddMessage2Log($exception->getMessage(), 'belveb.awards');
                $errors[] = AdminView::errorText(new AwardsException('generic'));
            }
        }
    } elseif ($op === 'refresh_snapshot' && is_array($record)) {
        try {
            AwardService::refreshSnapshot($id, (int) CurrentUser::get()->getId());
            LocalRedirect('belveb_awards_edit.php?lang=' . LANGUAGE_ID . '&ID=' . $id . '&ok=refresh_snapshot');
        } catch (AwardsException $exception) {
            $errors[] = AdminView::errorText($exception);
        } catch (\Throwable $exception) {
            \AddMessage2Log($exception->getMessage(), 'belveb.awards');
            $errors[] = AdminView::errorText(new AwardsException('generic'));
        }
    } elseif ($typeId < 1 && $userIds === [] && ($op === 'draft' || $op === 'save' || $op === 'save_publish')) {
        $errors[] = AdminView::errorText(new AwardsException('category'));
        $errors[] = AdminView::errorText(new AwardsException('no_users'));
    } else {
        $actorId = (int) CurrentUser::get()->getId();
        $input = new AwardInput(
            $typeId,
            $userIds,
            $parseDate($dateRaw),
            $reason,
            $badge,
            isset($_FILES['PHOTO']) && is_array($_FILES['PHOTO']) ? $_FILES['PHOTO'] : null,
            isset($_FILES['SCAN']) && is_array($_FILES['SCAN']) ? $_FILES['SCAN'] : null,
            $removePhoto,
            $removeScan,
        );
        try {
            if ($creating && ($op === 'draft' || $op === 'save' || $op === 'save_publish')) {
                $result = AwardService::create($input, $actorId, $op === 'save_publish');
                if ($result->created === []) {
                    $skipped = $result->skipped;
                    if ($skipped === []) {
                        $errors[] = AdminView::errorText(new AwardsException('generic'));
                    }
                } elseif (count($result->created) === 1 && $result->skipped === []) {
                    LocalRedirect('belveb_awards_edit.php?lang=' . LANGUAGE_ID . '&ID=' . $result->created[0] . '&ok=' . rawurlencode($op));
                } else {
                    $batch = (string) $result->batchId;
                    $createdId = (int) $result->created[0];
                    if ($result->skipped !== []) {
                        $skipKey = $batch !== '' ? $batch : ('id:' . $createdId);
                        $_SESSION['BELVEB_AWARDS_SKIPPED'][$skipKey] = $result->skipped;
                    }
                    $target = $batch !== ''
                        ? 'belveb_awards_list.php?lang=' . LANGUAGE_ID . '&batch=' . $batch
                        : 'belveb_awards_edit.php?lang=' . LANGUAGE_ID . '&ID=' . $createdId;
                    LocalRedirect($target . '&created=' . count($result->created) . '&skipped=' . count($result->skipped));
                }
            } elseif (is_array($record) && ($op === 'save' || $op === 'save_publish')) {
                AwardService::update($id, $input, $actorId, $op === 'save_publish');
                LocalRedirect('belveb_awards_edit.php?lang=' . LANGUAGE_ID . '&ID=' . $id . '&ok=' . rawurlencode($op));
            } elseif (is_array($record) && $op === 'publish') {
                AwardService::publish($id, $actorId);
                LocalRedirect('belveb_awards_edit.php?lang=' . LANGUAGE_ID . '&ID=' . $id . '&ok=publish');
            } elseif (is_array($record) && $op === 'unpublish') {
                AwardService::unpublish($id, $actorId);
                LocalRedirect('belveb_awards_edit.php?lang=' . LANGUAGE_ID . '&ID=' . $id . '&ok=unpublish');
            }
        } catch (AwardsException $exception) {
            $errors[] = AdminView::errorText($exception);
        } catch (\Throwable $exception) {
            \AddMessage2Log($exception->getMessage(), 'belveb.awards');
            $errors[] = AdminView::errorText(new AwardsException('generic'));
        }
    }
}

$categories = $ready ? Categories::all(true) : [];
if (is_array($record)) {
    $currentCategory = $record['category'] ?? null;
    if (is_array($currentCategory) && $currentCategory['active'] !== true) {
        $known = false;
        foreach ($categories as $category) {
            if ((int) $category['id'] === (int) $currentCategory['id']) {
                $known = true;
            }
        }
        if (!$known) {
            $categories[] = $currentCategory;
        }
    }
}
$categoryMap = [];
foreach ($categories as $category) {
    $categoryMap[(string) $category['id']] = [
        'criteria' => (string) ($category['criteria'] ?? ''),
        'label' => (string) ($category['labelTitle'] ?? ''),
    ];
}

$userMap = [];
if ($userIds !== []) {
    $userRows = UserTable::getList([
        'filter' => ['@ID' => $userIds],
        'select' => array_values(array_filter([
            'ID',
            'LOGIN',
            'NAME',
            'LAST_NAME',
            'SECOND_NAME',
            'WORK_POSITION',
            'WORK_DEPARTMENT',
            \Belveb\Awards\Employee::tabNumberField(),
        ])),
    ]);
    while ($userRow = $userRows->fetch()) {
        $userMap[(int) $userRow['ID']] = $userRow;
    }
}
$userLine = static function (int $userId) use ($userMap): string {
    $user = $userMap[$userId] ?? null;
    if (!is_array($user)) {
        return '#' . $userId;
    }
    $name = trim(
        (string) ($user['LAST_NAME'] ?? '')
        . ' ' . (string) ($user['NAME'] ?? '')
        . ' ' . (string) ($user['SECOND_NAME'] ?? '')
    );
    if ($name === '') {
        $name = (string) ($user['LOGIN'] ?? ('#' . $userId));
    }
    $tabField = \Belveb\Awards\Employee::tabNumberField();
    $parts = array_filter([
        $name,
        trim((string) ($user['WORK_POSITION'] ?? '')),
        trim((string) ($user['WORK_DEPARTMENT'] ?? '')),
        $tabField === null ? '' : trim((string) ($user[$tabField] ?? '')),
    ], static fn (string $part): bool => $part !== '');

    return implode(', ', $parts);
};

if ($skipped === [] && $id > 0 && (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST')) {
    $skipKey = 'id:' . $id;
    if (isset($_SESSION['BELVEB_AWARDS_SKIPPED'][$skipKey]) && is_array($_SESSION['BELVEB_AWARDS_SKIPPED'][$skipKey])) {
        $skipped = $_SESSION['BELVEB_AWARDS_SKIPPED'][$skipKey];
        unset($_SESSION['BELVEB_AWARDS_SKIPPED'][$skipKey]);
    }
}

$APPLICATION->SetTitle(Loc::getMessage('BELVEB_AWARDS_ADM_EDIT_TITLE'));
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_after.php';

if (!$ready) {
    CAdminMessage::ShowMessage(['TYPE' => 'ERROR', 'MESSAGE' => Loc::getMessage('BELVEB_AWARDS_ADM_STORAGE')]);
    require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin.php';
    return;
}
if ($missing) {
    CAdminMessage::ShowMessage(['TYPE' => 'ERROR', 'MESSAGE' => Loc::getMessage('BELVEB_AWARDS_ADM_NOT_FOUND')]);
    echo '<p><a href="belveb_awards_list.php?lang=' . LANGUAGE_ID . '">' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_AWARDS_ADM_BACK')) . '</a></p>';
    require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin.php';
    return;
}
foreach ($errors as $error) {
    CAdminMessage::ShowMessage(['TYPE' => 'ERROR', 'MESSAGE' => $error]);
}
if ($skipped !== []) {
    echo '<p>' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_AWARDS_ADM_SKIPPED_TITLE')) . '</p><table class="adm-list-table">';
    foreach ($skipped as $skippedRow) {
        $context = is_array($skippedRow['context'] ?? null) ? $skippedRow['context'] : [];
        if (!isset($context['NAME'])) {
            $context['NAME'] = (string) ($skippedRow['name'] ?? '');
        }
        $text = AdminView::errorText(new AwardsException((string) ($skippedRow['error'] ?? 'generic'), '', $context));
        echo '<tr><td>' . htmlspecialcharsbx((string) ($skippedRow['name'] ?? '')) . '</td><td>' . htmlspecialcharsbx($text) . '</td></tr>';
    }
    echo '</table>';
}
$ok = (string) ($_GET['ok'] ?? '');
$okKey = [
    'draft' => 'BELVEB_AWARDS_ADM_SAVED',
    'save' => 'BELVEB_AWARDS_ADM_SAVED',
    'save_publish' => 'BELVEB_AWARDS_ADM_PUBLISHED',
    'publish' => 'BELVEB_AWARDS_ADM_PUBLISHED',
    'unpublish' => 'BELVEB_AWARDS_ADM_UNPUBLISHED',
    'refresh_snapshot' => 'BELVEB_AWARDS_ADM_REFRESHED',
][$ok] ?? '';
if ($okKey !== '' && $errors === []) {
    CAdminMessage::ShowMessage(['TYPE' => 'OK', 'MESSAGE' => Loc::getMessage($okKey)]);
}

$aTabs = [[
    'DIV' => 'edit1',
    'TAB' => Loc::getMessage('BELVEB_AWARDS_ADM_TAB'),
    'TITLE' => Loc::getMessage('BELVEB_AWARDS_ADM_TAB'),
]];
$tabControl = new CAdminForm('belveb_awards_form', $aTabs);
$formName = $tabControl->GetFormName();
$action = $APPLICATION->GetCurPage() . '?lang=' . LANGUAGE_ID . ($id > 0 ? '&ID=' . $id : '');
$tabControl->BeginEpilogContent();
echo bitrix_sessid_post();
if ($id > 0) {
    echo '<input type="hidden" name="ID" value="' . $id . '">';
}
$tabControl->EndEpilogContent();
$tabControl->Begin([
    'FORM_ACTION' => $action,
    'FORM_ENCTYPE' => 'multipart/form-data',
]);
$tabControl->BeginNextFormTab();

if (is_array($record)) {
    $statusText = AdminView::statusName($status);
    $statusText .= '. ' . Loc::getMessage('BELVEB_AWARDS_ADM_PUBLISHED_AT') . ': ' . AdminView::formatDateTime($record['PUBLISHED_AT'] ?? null);
    $statusText .= '. ' . Loc::getMessage('BELVEB_AWARDS_ADM_UNPUBLISHED_AT') . ': ' . AdminView::formatDateTime($record['UNPUBLISHED_AT'] ?? null);
    $authorId = (int) ($record['CREATED_BY'] ?? 0);
    $statusText .= '. ' . Loc::getMessage('BELVEB_AWARDS_ADM_AUTHOR') . ': ' . ($authorId > 0 ? $authorId : (string) Loc::getMessage('BELVEB_AWARDS_DASH'));
    $statusText .= '. ' . Loc::getMessage('BELVEB_AWARDS_ADM_CREATED') . ': ' . AdminView::formatDateTime($record['CREATED_AT'] ?? null);
    $tabControl->AddViewField('STATUS', Loc::getMessage('BELVEB_AWARDS_ADM_FIELD_STATUS'), htmlspecialcharsbx($statusText));
    $snapshot = htmlspecialcharsbx((string) ($record['SNAP_FULL_NAME'] ?? ''))
        . ', ' . htmlspecialcharsbx((string) ($record['SNAP_POSITION'] ?? ''))
        . ', ' . htmlspecialcharsbx((string) ($record['SNAP_DEPARTMENT'] ?? ''))
        . ', ' . htmlspecialcharsbx((string) ($record['SNAP_TAB_NUMBER'] ?? ''));
    $snapshot .= ' <button type="submit" name="op" value="refresh_snapshot" id="belveb-awards-refresh">'
        . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_AWARDS_ADM_REFRESH')) . '</button>';
    $tabControl->AddViewField('SNAPSHOT', Loc::getMessage('BELVEB_AWARDS_ADM_FIELD_SNAPSHOT'), $snapshot);
}

$tabControl->BeginCustomField('TYPE_ID', Loc::getMessage('BELVEB_AWARDS_ADM_FIELD_CATEGORY'), true);
echo '<tr><td width="40%">' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_AWARDS_ADM_FIELD_CATEGORY')) . '</td><td>';
echo '<select name="TYPE_ID" id="belveb-awards-type">';
echo '<option value="">' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_AWARDS_ADM_CHOOSE')) . '</option>';
foreach ($categories as $category) {
    $selected = (int) $category['id'] === $typeId ? ' selected' : '';
    $label = (string) $category['name'];
    if ($category['active'] !== true) {
        $label .= ' ' . Loc::getMessage('BELVEB_AWARDS_INACTIVE');
    }
    echo '<option value="' . (int) $category['id'] . '"' . $selected . '>' . htmlspecialcharsbx($label) . '</option>';
}
echo '</select>';
echo '<div id="belveb-awards-criteria"></div>';
echo '</td></tr>';
$tabControl->EndCustomField('TYPE_ID');

$tabControl->BeginCustomField('USER_IDS', Loc::getMessage($creating ? 'BELVEB_AWARDS_ADM_FIELD_USERS' : 'BELVEB_AWARDS_ADM_FIELD_USER'), true);
echo '<tr><td>' . htmlspecialcharsbx((string) Loc::getMessage($creating ? 'BELVEB_AWARDS_ADM_FIELD_USERS' : 'BELVEB_AWARDS_ADM_FIELD_USER')) . '</td><td>';
echo '<div id="belveb-awards-users">';
foreach ($userIds as $userId) {
    echo '<div class="belveb-awards-user">';
    echo '<input type="hidden" name="USER_IDS[]" value="' . (int) $userId . '">';
    echo htmlspecialcharsbx($userLine($userId));
    if ($draft) {
        echo ' <button type="button" class="belveb-awards-remove">' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_AWARDS_ADM_REMOVE_USER')) . '</button>';
    }
    echo '</div>';
}
echo '</div>';
if ($draft) {
    echo '<div style="position:relative;max-width:480px">';
    echo '<input type="text" id="belveb-awards-q" autocomplete="off" placeholder="' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_AWARDS_ADM_SEARCH')) . '">';
    echo '<div id="belveb-awards-results" style="position:absolute;z-index:20;left:0;right:0;background:#fff;border:1px solid #c4ced2;display:none;max-height:240px;overflow:auto"></div>';
    echo '</div>';
}
if ($creating) {
    echo '<p id="belveb-awards-bulk"' . (count($userIds) > 1 ? '' : ' style="display:none"') . '></p>';
}
echo '</td></tr>';
$tabControl->EndCustomField('USER_IDS');

$tabControl->BeginCustomField('AWARDED_AT', Loc::getMessage('BELVEB_AWARDS_ADM_FIELD_DATE'), true);
echo '<tr><td>' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_AWARDS_ADM_FIELD_DATE')) . '</td><td>';
echo CalendarDate('AWARDED_AT', $dateRaw, $formName);
echo '</td></tr>';
$tabControl->EndCustomField('AWARDED_AT');

$tabControl->BeginCustomField('REASON', Loc::getMessage('BELVEB_AWARDS_ADM_FIELD_REASON'));
echo '<tr><td>' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_AWARDS_ADM_FIELD_REASON')) . '</td><td>';
echo '<textarea name="REASON" id="belveb-awards-reason" rows="5" cols="60">' . htmlspecialcharsbx($reason) . '</textarea>';
echo '<div id="belveb-awards-reason-left"></div>';
echo '</td></tr>';
$tabControl->EndCustomField('REASON');

$tabControl->AddEditField(
    'BADGE_TEXT',
    Loc::getMessage('BELVEB_AWARDS_ADM_FIELD_BADGE'),
    false,
    ['size' => 60, 'maxlength' => 128, 'id' => 'belveb-awards-badge'],
    $badge
);
$tabControl->BeginCustomField('BADGE_HINT', '');
echo '<tr><td></td><td>' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_AWARDS_ADM_BADGE_HINT')) . '</td></tr>';
$tabControl->EndCustomField('BADGE_HINT');

$tabControl->BeginCustomField('PHOTO', Loc::getMessage('BELVEB_AWARDS_ADM_FIELD_PHOTO'));
echo '<tr><td>' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_AWARDS_ADM_FIELD_PHOTO')) . '</td><td>';
if (is_array($record) && (int) ($record['PHOTO_ID'] ?? 0) > 0) {
    $photoSrc = (string) \CFile::GetPath((int) $record['PHOTO_ID']);
    if ($photoSrc !== '') {
        echo '<div><img src="' . htmlspecialcharsbx($photoSrc) . '" width="80" alt=""></div>';
    }
    echo '<label><input type="checkbox" name="REMOVE_PHOTO" value="Y"' . ($removePhoto ? ' checked' : '') . '> '
        . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_AWARDS_ADM_REMOVE_PHOTO')) . '</label><br>';
}
echo '<input type="file" name="PHOTO" accept=".jpg,.jpeg,.png,.webp">';
echo '<div>' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_AWARDS_ADM_PHOTO_HINT')) . '</div>';
echo '</td></tr>';
$tabControl->EndCustomField('PHOTO');

$tabControl->BeginCustomField('SCAN', Loc::getMessage('BELVEB_AWARDS_ADM_FIELD_SCAN'));
echo '<tr><td>' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_AWARDS_ADM_FIELD_SCAN')) . '</td><td>';
if (is_array($record) && (int) ($record['SCAN_ID'] ?? 0) > 0 && (int) ($record['ID'] ?? 0) > 0) {
    $scanHref = '/bitrix/services/main/ajax.php?' . http_build_query([
        'mode' => 'class',
        'c' => 'belveb:awards.my',
        'action' => 'scan',
        'id' => (int) $record['ID'],
        'sessid' => bitrix_sessid(),
    ]);
    echo '<div><a href="' . htmlspecialcharsbx($scanHref) . '">' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_AWARDS_SCAN_YES')) . '</a></div>';
    echo '<label><input type="checkbox" name="REMOVE_SCAN" value="Y"' . ($removeScan ? ' checked' : '') . '> '
        . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_AWARDS_ADM_REMOVE_SCAN')) . '</label><br>';
}
echo '<input type="file" name="SCAN" accept=".jpg,.jpeg,.png,.pdf">';
echo '<div>' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_AWARDS_ADM_SCAN_HINT')) . '</div>';
echo '</td></tr>';
$tabControl->EndCustomField('SCAN');

$buttons = '';
if ($creating) {
    $buttons .= '<button type="submit" class="adm-btn-save" name="op" value="draft">' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_AWARDS_ADM_SAVE_DRAFT')) . '</button> ';
    $buttons .= '<button type="submit" name="op" value="save_publish">' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_AWARDS_ADM_SAVE_PUBLISH')) . '</button>';
} else {
    $buttons .= '<button type="submit" class="adm-btn-save" name="op" value="save">' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_AWARDS_ADM_SAVE')) . '</button> ';
    if ($status === AwardTable::STATUS_DRAFT) {
        $buttons .= '<button type="submit" name="op" value="save_publish">' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_AWARDS_ADM_SAVE_PUBLISH')) . '</button> ';
    } elseif ($status === AwardTable::STATUS_PUBLISHED) {
        $buttons .= '<button type="submit" name="op" value="unpublish">' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_AWARDS_ADM_UNPUBLISH')) . '</button> ';
    } else {
        $buttons .= '<button type="submit" name="op" value="publish">' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_AWARDS_ADM_PUBLISH')) . '</button> ';
    }
    if (Access::canDelete()) {
        $buttons .= '<button type="submit" name="op" value="delete" id="belveb-awards-delete" style="float:right">'
            . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_AWARDS_ADM_DELETE')) . '</button>';
    }
}
$tabControl->Buttons(['btnSave' => false, 'btnApply' => false, 'btnCancel' => false], $buttons);
$tabControl->Show();

$phrases = [
    'remove' => (string) Loc::getMessage('BELVEB_AWARDS_ADM_REMOVE_USER'),
    'bulk' => (string) Loc::getMessage('BELVEB_AWARDS_ADM_BULK'),
    'left' => (string) Loc::getMessage('BELVEB_AWARDS_ADM_REASON_LEFT'),
    'refresh' => (string) Loc::getMessage('BELVEB_AWARDS_ADM_REFRESH_CONFIRM'),
    'delete' => (string) Loc::getMessage('BELVEB_AWARDS_ADM_DELETE_CONFIRM', [
        '#NAME#' => is_array($record) ? (string) ($record['SNAP_FULL_NAME'] ?? '') : '',
    ]),
];
$searchUrl = 'belveb_awards_user_search.php?lang=' . LANGUAGE_ID;
?>
<script>
(function () {
    var formName = <?= CUtil::PhpToJSObject($formName) ?>;
    var single = <?= $creating ? 'false' : 'true' ?>;
    var searchUrl = <?= CUtil::PhpToJSObject($searchUrl) ?>;
    var sessid = <?= CUtil::PhpToJSObject(bitrix_sessid()) ?>;
    var phrases = <?= CUtil::PhpToJSObject($phrases) ?>;
    var categories = <?= CUtil::PhpToJSObject($categoryMap) ?>;
    var form = document.forms[formName];
    if (form) {
        form.enctype = 'multipart/form-data';
    }
    var type = document.getElementById('belveb-awards-type');
    var criteria = document.getElementById('belveb-awards-criteria');
    var badge = document.getElementById('belveb-awards-badge') || (form && form.elements.BADGE_TEXT);
    function showCategory() {
        var item = categories[type ? type.value : ''] || {criteria: '', label: ''};
        if (criteria) {
            criteria.textContent = item.criteria || '';
        }
        if (badge) {
            badge.placeholder = item.label || '';
        }
    }
    if (type) {
        type.addEventListener('change', showCategory);
    }
    showCategory();
    var reason = document.getElementById('belveb-awards-reason');
    var left = document.getElementById('belveb-awards-reason-left');
    function countReason() {
        if (!reason || !left) {
            return;
        }
        var rest = 2000 - Array.from(reason.value).length;
        left.textContent = phrases.left.replace('#N#', String(rest));
    }
    if (reason) {
        reason.addEventListener('input', countReason);
    }
    countReason();
    var box = document.getElementById('belveb-awards-users');
    var bulk = document.getElementById('belveb-awards-bulk');
    function userCount() {
        return box ? box.querySelectorAll('input[name="USER_IDS[]"]').length : 0;
    }
    function showBulk() {
        if (!bulk) {
            return;
        }
        var count = userCount();
        bulk.style.display = count > 1 ? '' : 'none';
        bulk.textContent = phrases.bulk.replace('#N#', String(count));
    }
    showBulk();
    function hasUser(id) {
        return !!(box && box.querySelector('input[name="USER_IDS[]"][value="' + id + '"]'));
    }
    function addUser(item) {
        if (!box) {
            return;
        }
        if (single) {
            box.textContent = '';
        } else if (hasUser(item.id)) {
            return;
        }
        var row = document.createElement('div');
        row.className = 'belveb-awards-user';
        var hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = 'USER_IDS[]';
        hidden.value = String(item.id);
        var label = [item.name, item.position, item.department, item.tabNumber].filter(Boolean).join(', ');
        var remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'belveb-awards-remove';
        remove.textContent = phrases.remove;
        row.appendChild(hidden);
        row.appendChild(document.createTextNode(label + ' '));
        row.appendChild(remove);
        box.appendChild(row);
        showBulk();
    }
    if (box) {
        box.addEventListener('click', function (event) {
            var target = event.target;
            if (!target.classList || !target.classList.contains('belveb-awards-remove')) {
                return;
            }
            var row = target.closest('.belveb-awards-user');
            if (row) {
                row.remove();
            }
            showBulk();
        });
    }
    var input = document.getElementById('belveb-awards-q');
    var results = document.getElementById('belveb-awards-results');
    var timer = null;
    function hideResults() {
        if (results) {
            results.style.display = 'none';
            results.textContent = '';
        }
    }
    if (input && results) {
        input.addEventListener('input', function () {
            clearTimeout(timer);
            var query = input.value.trim();
            if (query.length < 2) {
                hideResults();
                return;
            }
            timer = setTimeout(function () {
                var url = searchUrl + '&q=' + encodeURIComponent(query) + '&sessid=' + encodeURIComponent(sessid);
                fetch(url, {credentials: 'same-origin'})
                    .then(function (response) { return response.json(); })
                    .then(function (data) {
                        results.textContent = '';
                        var items = data && data.items ? data.items : [];
                        items.forEach(function (item) {
                            var button = document.createElement('button');
                            button.type = 'button';
                            button.style.display = 'block';
                            button.style.width = '100%';
                            button.style.textAlign = 'left';
                            button.textContent = [item.name, item.position, item.department, item.tabNumber].filter(Boolean).join(', ');
                            button.addEventListener('click', function () {
                                addUser(item);
                                input.value = '';
                                hideResults();
                            });
                            results.appendChild(button);
                        });
                        results.style.display = items.length ? '' : 'none';
                    })
                    .catch(function () { hideResults(); });
            }, 300);
        });
        input.addEventListener('blur', function () {
            setTimeout(hideResults, 200);
        });
    }
    var refresh = document.getElementById('belveb-awards-refresh');
    if (refresh) {
        refresh.addEventListener('click', function (event) {
            if (!window.confirm(phrases.refresh)) {
                event.preventDefault();
            }
        });
    }
    var removeAward = document.getElementById('belveb-awards-delete');
    if (removeAward) {
        removeAward.addEventListener('click', function (event) {
            if (!window.confirm(phrases.delete)) {
                event.preventDefault();
            }
        });
    }
})();
</script>
<?php
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin.php';
