<?php

require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_before.php';

use Belveb\Notify\Access;
use Belveb\Notify\AdminLog;
use Belveb\Notify\AdminView;
use Belveb\Notify\Audience;
use Belveb\Notify\Draft;
use Belveb\Notify\Html;
use Belveb\Notify\NotificationService;
use Belveb\Notify\NotifyException;
use Belveb\NotifyInstaller;
use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Type\DateTime;
use Bitrix\Main\UserTable;

Loc::loadMessages(__FILE__);
Loc::loadMessages($_SERVER['DOCUMENT_ROOT'] . '/local/php_interface/include/classes/Notify/AdminView.php');
Loc::loadMessages($_SERVER['DOCUMENT_ROOT'] . '/local/php_interface/include/classes/Notify/Type/UrgentType.php');
Access::requirePage();

$APPLICATION->SetTitle(Loc::getMessage('BELVEB_NOTIFY_ADM_EDIT_TITLE'));

$ready = NotifyInstaller::tableReady();
if ($ready) {
    try {
        NotificationService::requireStorage();
    } catch (NotifyException) {
        $ready = false;
    }
}
$step = (string) ($_POST['step'] ?? 'form');
if ($step !== 'send' && $step !== 'form') {
    $step = 'form';
}

$title = (string) ($_POST['TITLE'] ?? '');
$body = (string) ($_POST['BODY'] ?? '');
$audience = (string) ($_POST['AUDIENCE'] ?? Audience::EMPLOYEES);
$token = preg_replace('/[^a-f0-9]/', '', (string) ($_POST['TOKEN'] ?? '')) ?? '';
$expiresRaw = trim((string) ($_POST['EXPIRES_AT'] ?? ''));
$userIds = [];
$rawIds = $_POST['USER_IDS'] ?? [];
if (is_array($rawIds)) {
    foreach ($rawIds as $raw) {
        $id = (int) $raw;
        if ($id > 0) {
            $userIds[] = $id;
        }
    }
}
$picked = (int) ($_POST['NOTIFY_USER'] ?? 0);
if ($picked > 0) {
    $userIds[] = $picked;
}
$copyCap = false;
$error = '';

if ($token === '') {
    $token = bin2hex(random_bytes(16));
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $copyId = (int) ($_GET['COPY_ID'] ?? 0);
    if ($copyId > 0 && $ready) {
        try {
            $copied = NotificationService::message($copyId);
        } catch (NotifyException) {
            $copied = null;
        }
        if (is_array($copied) && $copied['type'] === 'urgent') {
            $title = (string) $copied['title'];
            $body = (string) $copied['body'];
            $audience = (string) $copied['audience'];
            if ($copied['expiresAt'] instanceof DateTime) {
                $expiresRaw = $copied['expiresAt']->format('d.m.Y H:i:s');
            }
            if ($audience === Audience::USERS) {
                $copiedList = NotificationService::recipientList($copyId, ['status' => 'all'], 0, 200);
                foreach ($copiedList['items'] as $item) {
                    $userIds[] = (int) $item['userId'];
                }
                $copyCap = $copiedList['total'] > 200;
            }
        }
    }
}
$userIds = array_values(array_unique($userIds));

$audienceCodes = [
    Audience::USERS,
    Audience::EMPLOYEES,
    Audience::BOSSES,
    Audience::EMPLOYEES_BOSSES,
];
if (!in_array($audience, $audienceCodes, true)) {
    $audience = Audience::EMPLOYEES;
}

$makeDraft = static function () use ($title, $body, $audience, $userIds, $token, $expiresRaw): Draft {
    $expiresAt = null;
    if ($expiresRaw !== '') {
        try {
            $expiresAt = new DateTime($expiresRaw);
        } catch (\Throwable) {
            throw new NotifyException('expires');
        }
        if ($expiresAt->getTimestamp() <= time()) {
            throw new NotifyException('expires');
        }
    }

    return new Draft(
        type: 'urgent',
        audience: Audience::fromCode($audience, $userIds),
        title: $title,
        body: $body,
        payload: [],
        authorId: null,
        createdBy: (int) CurrentUser::get()->getId() ?: null,
        sourceType: 'admin',
        sourceId: null,
        dedupKey: 'admin:' . $token,
        expiresAt: $expiresAt,
    );
};

if ($ready && $step === 'send') {
    if (!check_bitrix_sessid()) {
        $error = (string) Loc::getMessage('BELVEB_NOTIFY_ADM_ERR_SESSID');
        $step = 'form';
    } elseif (!Access::canManage()) {
        $error = (string) Loc::getMessage('BELVEB_NOTIFY_ADM_ERR_ACCESS');
        $step = 'form';
    } elseif (Html::clean($body) === '') {
        $error = (string) Loc::getMessage('BELVEB_NOTIFY_ADM_ERR_BODY');
        $step = 'form';
    } else {
        try {
            $draft = $makeDraft();
            $result = NotificationService::send($draft);
            AdminLog::sent($result, $draft);
            if ($result->duplicate) {
                $query = 'ID=' . $result->messageId . '&duplicate=Y';
            } elseif ($result->queued) {
                $query = 'ID=' . $result->messageId . '&queued=' . $result->expected;
            } else {
                $query = 'ID=' . $result->messageId . '&sent=' . $result->recipients;
            }
            LocalRedirect('belveb_notify_view.php?lang=' . LANGUAGE_ID . '&' . $query);
        } catch (NotifyException $exception) {
            $error = $exception->error === 'expires'
                ? (string) Loc::getMessage('BELVEB_NOTIFY_ADM_ERR_EXPIRES')
                : AdminView::errorText($exception);
            $step = 'form';
        } catch (\Throwable $exception) {
            \AddMessage2Log($exception->getMessage(), 'belveb.notify');
            $error = (string) Loc::getMessage('BELVEB_NOTIFY_ADM_ERR_GENERIC');
            $step = 'form';
        }
    }
}

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_after.php';

if (!$ready) {
    CAdminMessage::ShowMessage([
        'TYPE' => 'ERROR',
        'MESSAGE' => Loc::getMessage('BELVEB_NOTIFY_ADM_ERR_STORAGE'),
    ]);
    require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin.php';
    return;
}

if ($error !== '') {
    CAdminMessage::ShowMessage(['TYPE' => 'ERROR', 'MESSAGE' => $error]);
}
if ($copyCap) {
    CAdminMessage::ShowMessage([
        'TYPE' => 'OK',
        'MESSAGE' => Loc::getMessage('BELVEB_NOTIFY_ADM_COPY_USERS_CAP'),
    ]);
}

$aTabs = [
    [
        'DIV' => 'edit1',
        'TAB' => Loc::getMessage('BELVEB_NOTIFY_ADM_TAB'),
        'TITLE' => Loc::getMessage('BELVEB_NOTIFY_ADM_TAB'),
    ],
];
$tabControl = new CAdminForm('belveb_notify_form', $aTabs);
$formName = $tabControl->GetFormName();
$tabControl->BeginEpilogContent();
echo bitrix_sessid_post();
echo '<input type="hidden" name="step" value="send">';
echo '<input type="hidden" name="TOKEN" value="' . htmlspecialcharsbx($token) . '">';
echo '<input type="hidden" name="TYPE" value="urgent">';
$tabControl->EndEpilogContent();
$tabControl->Begin(['FORM_ACTION' => $APPLICATION->GetCurPage() . '?lang=' . LANGUAGE_ID]);
$tabControl->BeginNextFormTab();

$tabControl->AddViewField(
    'TYPE',
    Loc::getMessage('BELVEB_NOTIFY_ADM_FIELD_TYPE'),
    htmlspecialcharsbx((string) Loc::getMessage('BELVEB_NOTIFY_ADM_TYPE_URGENT'))
);
$tabControl->AddEditField(
    'TITLE',
    Loc::getMessage('BELVEB_NOTIFY_ADM_FIELD_TITLE'),
    false,
    ['size' => 80, 'maxlength' => 255, 'placeholder' => (string) Loc::getMessage('BELVEB_NOTIFY_URGENT_TITLE')],
    $title
);

$tabControl->BeginCustomField('BODY', Loc::getMessage('BELVEB_NOTIFY_ADM_FIELD_BODY'), true);
echo '<tr><td width="40%">' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_NOTIFY_ADM_FIELD_BODY')) . '</td><td>';
if (\CModule::IncludeModule('fileman') && class_exists('CLightHTMLEditor')) {
    $editor = new CLightHTMLEditor();
    $editor->Show([
        'id' => 'BODY',
        'width' => '100%',
        'height' => '280px',
        'inputName' => 'BODY',
        'content' => $body,
        'bResizable' => true,
        'bUseFileDialogs' => false,
        'bUseMedialib' => false,
        'bFloatMode' => false,
        'toolbarConfig' => [
            'Bold',
            'Italic',
            'Underline',
            'CreateLink',
            'DeleteLink',
            'InsertOrderedList',
            'InsertUnorderedList',
        ],
    ]);
} else {
    echo '<p>' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_NOTIFY_ADM_FILEMAN')) . '</p>';
    echo '<textarea name="BODY" rows="12" cols="70">' . htmlspecialcharsbx($body) . '</textarea>';
}
echo '<p>' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_NOTIFY_ADM_BODY_HINT')) . '</p>';
echo '</td></tr>';
$tabControl->EndCustomField('BODY');

$tabControl->BeginCustomField('AUDIENCE', Loc::getMessage('BELVEB_NOTIFY_ADM_FIELD_AUDIENCE'), true);
echo '<tr><td>' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_NOTIFY_ADM_FIELD_AUDIENCE')) . '</td><td>';
foreach ($audienceCodes as $code) {
    $id = 'audience_' . $code;
    echo '<div><label><input type="radio" name="AUDIENCE" id="' . htmlspecialcharsbx($id) . '" value="'
        . htmlspecialcharsbx($code) . '"' . ($audience === $code ? ' checked' : '') . '> '
        . htmlspecialcharsbx(AdminView::audienceName($code)) . '</label></div>';
}
echo '</td></tr>';
$tabControl->EndCustomField('AUDIENCE');

$userMap = [];
if ($userIds !== []) {
    $userRows = UserTable::getList([
        'filter' => ['@ID' => $userIds],
        'select' => ['ID', 'LOGIN', 'NAME', 'LAST_NAME', 'SECOND_NAME'],
    ]);
    while ($userRow = $userRows->fetch()) {
        $userMap[(int) $userRow['ID']] = $userRow;
    }
}
$tabControl->BeginCustomField('USER_IDS', Loc::getMessage('BELVEB_NOTIFY_ADM_FIELD_USERS'));
echo '<tr id="belveb-notify-users-row"><td>' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_NOTIFY_ADM_FIELD_USERS'))
    . '</td><td><div id="belveb-notify-users">';
foreach ($userIds as $id) {
    echo '<div class="belveb-notify-user">';
    echo '<input type="hidden" name="USER_IDS[]" value="' . (int) $id . '">';
    echo htmlspecialcharsbx(AdminView::userLabel($id, $userMap, 'BELVEB_NOTIFY_ADM_USER_DELETED'));
    echo ' <button type="button" class="belveb-notify-user-remove">' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_NOTIFY_ADM_REMOVE_USER')) . '</button>';
    echo '</div>';
}
echo '</div><div id="belveb-notify-picker">';
echo FindUserID('NOTIFY_USER', '', '', $formName);
echo '</div><button type="button" id="belveb-notify-add-user">' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_NOTIFY_ADM_ADD_USER')) . '</button>';
echo '</td></tr>';
$tabControl->EndCustomField('USER_IDS');

$tabControl->BeginCustomField('EXPIRES_AT', Loc::getMessage('BELVEB_NOTIFY_ADM_FIELD_EXPIRES'));
echo '<tr><td>' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_NOTIFY_ADM_FIELD_EXPIRES')) . '</td><td>';
echo CalendarDate('EXPIRES_AT', $expiresRaw, $formName, '19', true);
echo '</td></tr>';
$tabControl->EndCustomField('EXPIRES_AT');

$tabControl->Buttons(
    ['btnSave' => false, 'btnApply' => false, 'btnCancel' => false],
    '<input type="submit" class="adm-btn-save" value="'
        . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_NOTIFY_ADM_SEND')) . '">'
);
$tabControl->Show();
?>
<script>
(function () {
    var formName = <?= CUtil::PhpToJSObject($formName) ?>;
    var sendConfirm = <?= CUtil::PhpToJSObject((string) Loc::getMessage('BELVEB_NOTIFY_ADM_SEND_CONFIRM')) ?>;
    var removeLabel = <?= CUtil::PhpToJSObject((string) Loc::getMessage('BELVEB_NOTIFY_ADM_REMOVE_USER')) ?>;
    var row = document.getElementById('belveb-notify-users-row');
    var box = document.getElementById('belveb-notify-users');
    var add = document.getElementById('belveb-notify-add-user');
    var form = document.forms[formName];
    var pick = form && form.elements.NOTIFY_USER;
    if (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(sendConfirm)) {
                event.preventDefault();
            }
        });
    }
    function selectedUsers() {
        var checked = document.querySelector('input[name="AUDIENCE"]:checked');
        return checked && checked.value === 'users';
    }
    function toggle() {
        if (row) {
            row.style.display = selectedUsers() ? '' : 'none';
        }
    }
    document.querySelectorAll('input[name="AUDIENCE"]').forEach(function (input) {
        input.addEventListener('change', toggle);
    });
    toggle();
    function hasUser(id) {
        return !!box.querySelector('input[name="USER_IDS[]"][value="' + id + '"]');
    }
    function addUser(id, label) {
        if (!box || hasUser(id)) {
            return;
        }
        var item = document.createElement('div');
        item.className = 'belveb-notify-user';
        var hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = 'USER_IDS[]';
        hidden.value = String(id);
        var remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'belveb-notify-user-remove';
        remove.textContent = removeLabel;
        item.appendChild(hidden);
        item.appendChild(document.createTextNode(label + ' '));
        item.appendChild(remove);
        box.appendChild(item);
    }
    if (add) {
        add.addEventListener('click', function () {
            var button = document.querySelector('#belveb-notify-picker input[type="button"]');
            if (button) {
                button.click();
            }
        });
    }
    if (box) {
        box.addEventListener('click', function (event) {
            if (!event.target.classList || !event.target.classList.contains('belveb-notify-user-remove')) {
                return;
            }
            var item = event.target.closest('.belveb-notify-user');
            if (item) {
                item.remove();
            }
        });
    }
    if (pick && box) {
        var pendingId = 0;
        var tries = 0;
        function pickerText() {
            var span = document.getElementById('div_NOTIFY_USER');
            return span ? span.textContent.replace(/\s+/g, ' ').trim() : '';
        }
        function textPending(text) {
            return text === '' || text.indexOf('...') !== -1 || text.indexOf('ждите') !== -1;
        }
        function commit(id, text) {
            var pending = textPending(text);
            addUser(id, text && !pending ? text : ('#' + id));
            if (parseInt(pick.value, 10) === id) {
                pick.value = '';
            }
        }
        function clearPickerText() {
            var span = document.getElementById('div_NOTIFY_USER');
            if (span) {
                span.textContent = '';
            }
        }
        var timer = setInterval(function () {
            var id = parseInt(pick.value, 10) || 0;
            if (id !== pendingId) {
                if (pendingId) {
                    var stale = pickerText();
                    var own = !textPending(stale) && stale.indexOf('[' + pendingId + ']') !== -1;
                    commit(pendingId, own ? stale : '');
                    if (own) {
                        clearPickerText();
                    }
                }
                pendingId = id;
                tries = 0;
                return;
            }
            if (!pendingId) {
                return;
            }
            tries++;
            var text = pickerText();
            if (textPending(text) && tries <= 8) {
                return;
            }
            commit(pendingId, text);
            clearPickerText();
            pendingId = 0;
            tries = 0;
        }, 300);
        window.addEventListener('pagehide', function () {
            clearInterval(timer);
        });
    }
})();
</script>
<?php
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin.php';
