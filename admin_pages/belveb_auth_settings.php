<?php

require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_before.php';

use Belveb\Auth\Access;
use Belveb\Auth\AuthException;
use Belveb\Auth\Settings;
use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);
Access::requirePage();

$error = '';
$form = Settings::form();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!check_bitrix_sessid() || !Access::canEdit()) {
        $APPLICATION->AuthForm((string) Loc::getMessage('ACCESS_DENIED'));
    }
    $form['host'] = trim((string) ($_POST['host'] ?? ''));
    $form['port'] = trim((string) ($_POST['port'] ?? ''));
    $form['tls'] = trim((string) ($_POST['tls'] ?? ''));
    $form['baseDn'] = trim((string) ($_POST['base_dn'] ?? ''));
    $form['bindDn'] = trim((string) ($_POST['bind_dn'] ?? ''));
    $form['attribute'] = trim((string) ($_POST['attribute'] ?? ''));
    $form['supportEmail'] = trim((string) ($_POST['support_email'] ?? ''));
    try {
        Settings::save([
            'host' => $form['host'],
            'port' => $form['port'],
            'tls' => $form['tls'],
            'base_dn' => $form['baseDn'],
            'bind_dn' => $form['bindDn'],
            'attribute' => $form['attribute'],
            'support_email' => $form['supportEmail'],
            'bind_password' => (string) ($_POST['bind_password'] ?? ''),
        ], (int) CurrentUser::get()->getId());
        LocalRedirect('belveb_auth_settings.php?lang=' . LANGUAGE_ID . '&saved=1');
    } catch (AuthException $exception) {
        $key = 'BELVEB_AUTH_ADM_ERR_' . strtoupper($exception->error);
        $error = (string) Loc::getMessage($key);
        if ($error === '') {
            $error = (string) Loc::getMessage('BELVEB_AUTH_ADM_ERR_GENERIC');
        }
    } catch (\Throwable $exception) {
        \Belveb\UploadLog::write('ad_logs', $exception->getMessage());
        $error = (string) Loc::getMessage('BELVEB_AUTH_ADM_ERR_GENERIC');
    }
}

$APPLICATION->SetTitle(Loc::getMessage('BELVEB_AUTH_ADM_TITLE'));
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_after.php';

if (($_GET['saved'] ?? '') === '1') {
    CAdminMessage::ShowMessage(['TYPE' => 'OK', 'MESSAGE' => Loc::getMessage('BELVEB_AUTH_ADM_SAVED')]);
}
if ($error !== '') {
    CAdminMessage::ShowMessage(['TYPE' => 'ERROR', 'MESSAGE' => $error]);
}

$aTabs = [[
    'DIV' => 'edit1',
    'TAB' => Loc::getMessage('BELVEB_AUTH_ADM_TAB'),
    'TITLE' => Loc::getMessage('BELVEB_AUTH_ADM_TAB'),
]];
$tabControl = new CAdminForm('belveb_auth_settings', $aTabs);
$tabControl->BeginEpilogContent();
echo bitrix_sessid_post();
$tabControl->EndEpilogContent();
$tabControl->Begin([
    'FORM_ACTION' => $APPLICATION->GetCurPage() . '?lang=' . LANGUAGE_ID,
]);
$tabControl->BeginNextFormTab();

$fieldsBefore = [
    'host' => ['name' => 'host', 'label' => 'BELVEB_AUTH_ADM_HOST'],
    'port' => ['name' => 'port', 'label' => 'BELVEB_AUTH_ADM_PORT'],
];
$fieldsIdentity = [
    'baseDn' => ['name' => 'base_dn', 'label' => 'BELVEB_AUTH_ADM_BASE'],
    'bindDn' => ['name' => 'bind_dn', 'label' => 'BELVEB_AUTH_ADM_BIND'],
];
$fieldsTail = [
    'attribute' => ['name' => 'attribute', 'label' => 'BELVEB_AUTH_ADM_ATTRIBUTE'],
    'supportEmail' => ['name' => 'support_email', 'label' => 'BELVEB_AUTH_ADM_EMAIL'],
];
$paint = static function (CAdminForm $tabControl, array $fields, array $form): void {
    foreach ($fields as $key => $field) {
        $tabControl->BeginCustomField($field['name'], Loc::getMessage($field['label']));
        echo '<tr><td width="40%">' . htmlspecialcharsbx((string) Loc::getMessage($field['label'])) . '</td><td>';
        echo '<input type="text" name="' . htmlspecialcharsbx($field['name']) . '" value="'
            . htmlspecialcharsbx((string) $form[$key]) . '" size="50">';
        echo '</td></tr>';
        $tabControl->EndCustomField($field['name']);
    }
};
$paint($tabControl, $fieldsBefore, $form);

$tabControl->BeginCustomField('tls', Loc::getMessage('BELVEB_AUTH_ADM_TLS'));
echo '<tr><td width="40%">' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_AUTH_ADM_TLS')) . '</td><td>';
echo '<select name="tls">';
foreach (['' => 'BELVEB_AUTH_ADM_TLS_NONE', 'starttls' => 'BELVEB_AUTH_ADM_TLS_STARTTLS', 'ldaps' => 'BELVEB_AUTH_ADM_TLS_LDAPS'] as $value => $phrase) {
    $selected = $form['tls'] === $value ? ' selected' : '';
    echo '<option value="' . htmlspecialcharsbx($value) . '"' . $selected . '>'
        . htmlspecialcharsbx((string) Loc::getMessage($phrase)) . '</option>';
}
echo '</select></td></tr>';
$tabControl->EndCustomField('tls');
$paint($tabControl, $fieldsIdentity, $form);

$tabControl->BeginCustomField('bind_password', Loc::getMessage('BELVEB_AUTH_ADM_PASSWORD'));
echo '<tr><td width="40%">' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_AUTH_ADM_PASSWORD')) . '</td><td>';
echo '<input type="password" name="bind_password" value="" size="50" autocomplete="new-password">';
echo '<div>' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_AUTH_ADM_PASSWORD_HINT')) . '</div>';
if ($form['hasPassword']) {
    echo '<div>' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_AUTH_ADM_PASSWORD_SET')) . '</div>';
}
echo '</td></tr>';
$tabControl->EndCustomField('bind_password');
$paint($tabControl, $fieldsTail, $form);

$tabControl->Buttons([
    'btnSave' => true,
    'btnApply' => false,
    'btnCancel' => false,
]);
$tabControl->Show();

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin.php';
