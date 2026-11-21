<?php

require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_before.php';

use Belveb\Vacancies\Access;
use Belveb\Vacancies\AdminQuery;
use Belveb\Vacancies\AdminView;
use Belveb\Vacancies\Applicant;
use Belveb\Vacancies\ApplicationService;
use Belveb\Vacancies\ApplicationTable;
use Belveb\Vacancies\Files;
use Belveb\Vacancies\Iblocks;
use Belveb\Vacancies\Settings;
use Belveb\Vacancies\VacanciesException;
use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);
Access::requirePage();

$id = (int) ($_REQUEST['id'] ?? $_REQUEST['ID'] ?? 0);
$row = $id > 0 ? AdminQuery::get($id) : null;
$error = '';
$actorId = (int) CurrentUser::get()->getId();

if ($row !== null && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!check_bitrix_sessid() || !Access::canManage()) {
        $APPLICATION->AuthForm((string) Loc::getMessage('ACCESS_DENIED'));
    }
    $op = (string) ($_POST['op'] ?? 'save');
    try {
        if ($op === 'delete') {
            if (!Access::canDelete()) {
                $APPLICATION->AuthForm((string) Loc::getMessage('ACCESS_DENIED'));
            }
            ApplicationService::delete($id, $actorId);
            LocalRedirect('belveb_vacancies_applications.php?lang=' . LANGUAGE_ID . '&deleted=1');
        } elseif ($op === 'resend') {
            ApplicationService::resendMail($id, $actorId);
            LocalRedirect('belveb_vacancies_application.php?lang=' . LANGUAGE_ID . '&id=' . $id . '&resent=1');
        } else {
            ApplicationService::save($id, (string) ($_POST['STATUS'] ?? ''), (string) ($_POST['HR_NOTE'] ?? ''), $actorId);
            LocalRedirect('belveb_vacancies_application.php?lang=' . LANGUAGE_ID . '&id=' . $id . '&saved=1');
        }
    } catch (VacanciesException $exception) {
        $error = AdminView::errorText($exception);
        $row = AdminQuery::get($id);
    } catch (\Throwable $exception) {
        \AddMessage2Log($exception->getMessage(), 'belveb.vacancies');
        $error = (string) Loc::getMessage('BELVEB_VACANCIES_ADM_ERR_GENERIC');
    }
} elseif ($row !== null) {
    try {
        ApplicationService::markViewed($id, $actorId);
    } catch (VacanciesException $exception) {
        $error = AdminView::errorText($exception);
    }
    $row = AdminQuery::get($id);
}

$APPLICATION->SetTitle($row !== null
    ? Loc::getMessage('BELVEB_VACANCIES_ADM_CARD_TITLE', ['#ID#' => (string) $id])
    : Loc::getMessage('BELVEB_VACANCIES_ADM_NOT_FOUND'));

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_after.php';

if ($row === null) {
    CAdminMessage::ShowMessage([
        'TYPE' => 'ERROR',
        'MESSAGE' => Loc::getMessage('BELVEB_VACANCIES_ADM_NOT_FOUND'),
    ]);
    echo '<p><a href="belveb_vacancies_applications.php?lang=' . LANGUAGE_ID . '">'
        . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_VACANCIES_ADM_TO_LIST')) . '</a></p>';
    require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin.php';
    return;
}

if (($_GET['saved'] ?? '') === '1') {
    CAdminMessage::ShowMessage(['TYPE' => 'OK', 'MESSAGE' => Loc::getMessage('BELVEB_VACANCIES_ADM_SAVED')]);
}
if (($_GET['resent'] ?? '') === '1') {
    CAdminMessage::ShowMessage(['TYPE' => 'OK', 'MESSAGE' => Loc::getMessage('BELVEB_VACANCIES_ADM_RESENT')]);
}
if ($error !== '') {
    CAdminMessage::ShowMessage(['TYPE' => 'ERROR', 'MESSAGE' => $error]);
}

$dash = AdminView::dash();
$iblockId = (int) Iblocks::vacanciesId();
$vacancyId = (int) ($row['VACANCY_ID'] ?? 0);
$status = (string) ($row['STATUS'] ?? '');
$mail = (string) ($row['MAIL_STATUS'] ?? '');
$note = (string) ($row['HR_NOTE'] ?? '');
$userId = (int) ($row['USER_ID'] ?? 0);
$responsibleId = (int) ($row['RESPONSIBLE_ID'] ?? 0);
$resumeId = (int) ($row['RESUME_FILE_ID'] ?? 0);
$resume = $resumeId > 0 ? Files::describe($resumeId) : null;

$userLink = static function (int $userId, string $label) use ($dash): string {
    $text = htmlspecialcharsbx($label !== '' ? $label : $dash);
    if ($userId < 1) {
        return $text;
    }

    return '<a href="user_edit.php?lang=' . LANGUAGE_ID . '&ID=' . $userId . '">' . $text . '</a>';
};

$vacancyLabel = htmlspecialcharsbx((string) ($row['SNAP_VACANCY_NAME'] ?? ''));
if ($iblockId > 0 && $vacancyId > 0) {
    $edit = 'iblock_element_edit.php?IBLOCK_ID=' . $iblockId
        . '&type=' . Iblocks::TYPE_ID . '&ID=' . $vacancyId . '&lang=' . LANGUAGE_ID;
    $vacancyLabel = '<a href="' . htmlspecialcharsbx($edit) . '">' . $vacancyLabel . '</a>';
}
$public = rtrim(Settings::publicUrl(), '/') . '/#vacancy-' . $vacancyId;
$publicLink = '<a href="' . htmlspecialcharsbx($public) . '">' . htmlspecialcharsbx($public) . '</a>';

$allowed = ApplicationTable::TRANSITIONS[$status] ?? [];
$options = array_merge([$status], $allowed);

$aTabs = [[
    'DIV' => 'edit1',
    'TAB' => Loc::getMessage('BELVEB_VACANCIES_ADM_TAB'),
    'TITLE' => Loc::getMessage('BELVEB_VACANCIES_ADM_TAB'),
]];
$tabControl = new CAdminForm('belveb_vacancy_application', $aTabs);
$tabControl->BeginEpilogContent();
echo bitrix_sessid_post();
echo '<input type="hidden" name="id" value="' . $id . '">';
$tabControl->EndEpilogContent();
$tabControl->Begin([
    'FORM_ACTION' => $APPLICATION->GetCurPage() . '?lang=' . LANGUAGE_ID . '&id=' . $id,
]);
$tabControl->BeginNextFormTab();
$tabControl->AddViewField('CREATED_AT', Loc::getMessage('BELVEB_VACANCIES_ADM_FIELD_DATE'), htmlspecialcharsbx(AdminView::formatDateTime($row['CREATED_AT'] ?? null)));
$tabControl->AddViewField('VACANCY', Loc::getMessage('BELVEB_VACANCIES_ADM_FIELD_VACANCY'), $vacancyLabel);
$tabControl->AddViewField('PUBLIC', Loc::getMessage('BELVEB_VACANCIES_ADM_FIELD_PUBLIC'), $publicLink);
$responsible = $responsibleId > 0 ? Applicant::contact($responsibleId) : null;
$tabControl->AddViewField(
    'RESPONSIBLE',
    Loc::getMessage('BELVEB_VACANCIES_ADM_FIELD_RESPONSIBLE'),
    $userLink($responsibleId, is_array($responsible) ? $responsible['name'] : '')
);
$tabControl->AddViewField('NAME', Loc::getMessage('BELVEB_VACANCIES_ADM_FIELD_NAME'), $userLink($userId, (string) ($row['SNAP_FULL_NAME'] ?? '')));
$tabControl->AddViewField('POSITION', Loc::getMessage('BELVEB_VACANCIES_ADM_FIELD_POSITION'), htmlspecialcharsbx((string) ($row['SNAP_POSITION'] ?? '') ?: $dash));
$tabControl->AddViewField('DEPARTMENT', Loc::getMessage('BELVEB_VACANCIES_ADM_FIELD_DEPARTMENT'), htmlspecialcharsbx((string) ($row['SNAP_DEPARTMENT'] ?? '') ?: $dash));
$tabControl->AddViewField('PHONE', Loc::getMessage('BELVEB_VACANCIES_ADM_FIELD_PHONE'), htmlspecialcharsbx((string) ($row['SNAP_PHONE'] ?? '') ?: $dash));
$tabControl->AddViewField('EMAIL', Loc::getMessage('BELVEB_VACANCIES_ADM_FIELD_EMAIL'), htmlspecialcharsbx((string) ($row['SNAP_EMAIL'] ?? '') ?: $dash));
$comment = trim((string) ($row['COMMENT'] ?? ''));
$tabControl->AddViewField(
    'COMMENT',
    Loc::getMessage('BELVEB_VACANCIES_ADM_FIELD_COMMENT'),
    $comment === '' ? htmlspecialcharsbx($dash) : nl2br(htmlspecialcharsbx($comment))
);
$resumeHtml = htmlspecialcharsbx($dash);
if (is_array($resume)) {
    $resumeHtml = htmlspecialcharsbx($resume['name'] . ' (' . $resume['sizeText'] . ')')
        . ' <a href="belveb_vacancies_resume.php?lang=' . LANGUAGE_ID . '&id=' . $id . '">'
        . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_VACANCIES_ADM_DOWNLOAD')) . '</a>';
}
$tabControl->AddViewField('RESUME', Loc::getMessage('BELVEB_VACANCIES_ADM_FIELD_RESUME'), $resumeHtml);
$consent = Loc::getMessage('BELVEB_VACANCIES_ADM_CONSENT_AT', [
    '#DATE#' => AdminView::formatDateTime($row['CONSENT_AT'] ?? null),
    '#VERSION#' => (string) ($row['CONSENT_VERSION'] ?? ''),
]);
$tabControl->AddViewField('CONSENT', Loc::getMessage('BELVEB_VACANCIES_ADM_FIELD_CONSENT'), htmlspecialcharsbx((string) $consent));
$mailHtml = htmlspecialcharsbx(AdminView::mail($mail));
if ($mail === ApplicationTable::MAIL_FAILED || $mail === ApplicationTable::MAIL_SKIPPED) {
    $hint = $mail === ApplicationTable::MAIL_SKIPPED
        ? 'BELVEB_VACANCIES_ADM_MAIL_SKIPPED_HINT'
        : 'BELVEB_VACANCIES_ADM_MAIL_FAILED_HINT';
    $mailHtml .= '<br><span style="color:#c00">' . htmlspecialcharsbx((string) Loc::getMessage($hint)) . '</span>';
}
$tabControl->AddViewField('MAIL', Loc::getMessage('BELVEB_VACANCIES_ADM_FIELD_MAIL'), $mailHtml);

$tabControl->BeginCustomField('STATUS', Loc::getMessage('BELVEB_VACANCIES_ADM_FIELD_STATUS'), true);
echo '<tr><td width="40%">' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_VACANCIES_ADM_FIELD_STATUS')) . '</td><td>';
echo '<select name="STATUS">';
foreach ($options as $option) {
    if ($option === '') {
        continue;
    }
    $selected = $option === $status ? ' selected' : '';
    echo '<option value="' . htmlspecialcharsbx($option) . '"' . $selected . '>'
        . htmlspecialcharsbx(AdminView::status($option)) . '</option>';
}
echo '</select></td></tr>';
$tabControl->EndCustomField('STATUS');

$tabControl->BeginCustomField('HR_NOTE', Loc::getMessage('BELVEB_VACANCIES_ADM_FIELD_NOTE'));
echo '<tr><td>' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_VACANCIES_ADM_FIELD_NOTE')) . '</td><td>';
echo '<textarea name="HR_NOTE" rows="6" cols="60" maxlength="2000">' . htmlspecialcharsbx($note) . '</textarea>';
echo '</td></tr>';
$tabControl->EndCustomField('HR_NOTE');

$confirm = CUtil::JSEscape((string) Loc::getMessage('BELVEB_VACANCIES_ADM_DELETE_CONFIRM'));
$buttons = '<button type="submit" class="adm-btn-save" name="op" value="save">'
    . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_VACANCIES_ADM_SAVE')) . '</button> ';
if ($mail === ApplicationTable::MAIL_FAILED || $mail === ApplicationTable::MAIL_SKIPPED) {
    $buttons .= '<button type="submit" name="op" value="resend">'
        . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_VACANCIES_ADM_RESEND')) . '</button> ';
}
if (Access::canDelete()) {
    $buttons .= '<button type="submit" name="op" value="delete" onclick="return confirm(\'' . $confirm . '\')">'
        . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_VACANCIES_ADM_DELETE')) . '</button> ';
}
$buttons .= '<a class="adm-btn" href="belveb_vacancies_applications.php?lang=' . LANGUAGE_ID . '">'
    . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_VACANCIES_ADM_TO_LIST')) . '</a>';
$tabControl->Buttons(['btnSave' => false, 'btnApply' => false, 'btnCancel' => false], $buttons);
$tabControl->Show();

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin.php';
