<?php

require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_before.php';

use Belveb\Vacancies\Access;
use Belveb\Vacancies\AdminView;
use Belveb\Vacancies\Settings;
use Belveb\Vacancies\VacanciesException;
use Bitrix\Main\Config\Option;
use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);
Access::requireSettingsPage();

$error = '';
$actorId = (int) CurrentUser::get()->getId();
$text = trim((string) Option::get(Settings::MODULE_ID, 'subtitle', ''));

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!check_bitrix_sessid() || !Access::canEditSettings()) {
        $APPLICATION->AuthForm((string) Loc::getMessage('ACCESS_DENIED'));
    }
    $text = (string) ($_POST['subtitle'] ?? '');
    try {
        Settings::setSubtitle($text, $actorId);
        LocalRedirect('belveb_vacancies_settings.php?lang=' . LANGUAGE_ID . '&saved=1');
    } catch (VacanciesException $exception) {
        $error = AdminView::errorText($exception);
        $text = trim(strip_tags($text));
    } catch (\Throwable $exception) {
        \AddMessage2Log($exception->getMessage(), 'belveb.vacancies');
        $error = (string) Loc::getMessage('BELVEB_VACANCIES_ADM_ERR_GENERIC');
    }
}

$APPLICATION->SetTitle(Loc::getMessage('BELVEB_VACANCIES_ADM_SETTINGS_TITLE'));
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_after.php';

if (($_GET['saved'] ?? '') === '1') {
    CAdminMessage::ShowMessage(['TYPE' => 'OK', 'MESSAGE' => Loc::getMessage('BELVEB_VACANCIES_ADM_SAVED')]);
}
if ($error !== '') {
    CAdminMessage::ShowMessage(['TYPE' => 'ERROR', 'MESSAGE' => $error]);
}

$aTabs = [[
    'DIV' => 'edit1',
    'TAB' => Loc::getMessage('BELVEB_VACANCIES_ADM_SETTINGS_TAB'),
    'TITLE' => Loc::getMessage('BELVEB_VACANCIES_ADM_SETTINGS_TAB'),
]];
$tabControl = new CAdminForm('belveb_vacancies_settings', $aTabs);
$tabControl->BeginEpilogContent();
echo bitrix_sessid_post();
$tabControl->EndEpilogContent();
$tabControl->Begin([
    'FORM_ACTION' => $APPLICATION->GetCurPage() . '?lang=' . LANGUAGE_ID,
]);
$tabControl->BeginNextFormTab();
$tabControl->BeginCustomField('subtitle', Loc::getMessage('BELVEB_VACANCIES_ADM_FIELD_SUBTITLE'));
echo '<tr><td width="40%">' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_VACANCIES_ADM_FIELD_SUBTITLE')) . '</td><td>';
echo '<textarea name="subtitle" rows="4" cols="60" maxlength="' . Settings::SUBTITLE_MAX . '">'
    . htmlspecialcharsbx($text) . '</textarea>';
echo '<div>' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_VACANCIES_ADM_SUBTITLE_HINT')) . '</div>';
echo '</td></tr>';
$tabControl->EndCustomField('subtitle');
$tabControl->Buttons([
    'btnSave' => true,
    'btnApply' => false,
    'btnCancel' => false,
]);
$tabControl->Show();

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin.php';
