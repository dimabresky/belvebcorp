<?php

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_before.php';
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_js.php';

IncludeModuleLangFile(__FILE__);

global $APPLICATION, $USER;
$canEdit = is_object($USER)
    && $USER->IsAuthorized()
    && ($USER->CanDoOperation('edit_php') || $USER->CanDoOperation('fileman_edit_existent_files'));
if (!$canEdit) {
    $APPLICATION->AuthForm('');
}

if (!check_bitrix_sessid()) {
    echo GetMessage('BELVEB_LANDING_SESSION');
    require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin_js.php';
    return;
}

$editorName = (string) ($_POST['EDITOR_NAME'] ?? '');
if (preg_match('/^JSettingsEditorObj[A-Za-z0-9_]+$/', $editorName) !== 1) {
    $editorName = '';
}

$schemaPack = \Belveb\Landing\Payload::decode($_POST['DATA_SETTINGS'] ?? '');
$schema = $schemaPack['data'] ?? [];
$current = \Belveb\Landing\Payload::fields(\Belveb\Landing\Payload::decode($_POST['DATA'] ?? ''));
$html = '';
if (is_array($schema)) {
    $html = \Belveb\Landing\Form::render($schema, $current, [
        'add' => (string) GetMessage('BELVEB_LANDING_ADD'),
        'remove' => (string) GetMessage('BELVEB_LANDING_REMOVE'),
        'site' => defined('SITE_ID') ? (string) SITE_ID : 's1',
        'sessid' => bitrix_sessid(),
    ]);
}

$head = '<p><b>' . htmlspecialcharsbx((string) GetMessage('BELVEB_LANDING_FORM_TITLE')) . '</b></p>'
    . '<p class="note">' . htmlspecialcharsbx((string) GetMessage('BELVEB_LANDING_NOTE')) . '</p>';
$buttons = '';
if ($editorName !== '') {
    $buttons = '<input type="button" value="' . htmlspecialcharsbx((string) GetMessage('BELVEB_LANDING_SAVE')) . '" class="adm-btn-save" onclick="return BelvebLandingForm.saveFromPopup(\'' . $editorName . '\');">'
        . '<input type="button" name="cancel" value="' . htmlspecialcharsbx((string) GetMessage('BELVEB_LANDING_CANCEL')) . '" onclick="return BelvebLandingForm.cancelFromPopup(\'' . $editorName . '\');">';
}
?>
<script>
BX.WindowManager.Get().SetTitle('');
BX.WindowManager.Get().SetIcon('bx-edit-menu');
BX.WindowManager.Get().SetHead('<?= CUtil::JSEscape($head) ?>');
</script>
<style>
    #belveb-landing-root .adm-detail-tabs-block {
        background: url("/bitrix/panel/main/images/bx-admin-tabs-border-fon.png") repeat 0 0;
        margin: -4px 0 -2px;
        padding: 0 40px 0 0;
        position: relative;
        box-sizing: border-box;
    }
    #belveb-landing-root .adm-detail-tab {
        background: url("/bitrix/panel/main/images/bx-admin-sprite-small-2.webp") repeat-x 0 -2525px;
        display: inline-block;
        border-radius: 4px 4px 0 0;
        border: 1px solid #bec6c8;
        border-bottom: none;
        box-shadow: inset 0 1px 0 0 #fff;
        color: #3f4b54;
        cursor: pointer;
        height: 25px;
        font-size: 13px;
        font-weight: bold;
        margin: 10px 6px 8px 0;
        text-shadow: 0 1px #fff;
        position: relative;
        padding: 8px 15px 0;
        vertical-align: top;
    }
    #belveb-landing-root .adm-detail-tab:hover {
        background-position: 0 -2567px;
        color: #000;
    }
    #belveb-landing-root span.adm-detail-tab.adm-detail-tab-active {
        background-position: 0 -2473px;
        color: #000;
        margin: 4px 6px 8px 0;
        height: 26px;
        padding-top: 13px;
        z-index: 2;
        cursor: default;
    }
    #belveb-landing-root .adm-detail-content-wrap {
        background-color: #fff;
        border-radius: 0 0 4px 4px;
        border: 1px solid #ced7d8;
        border-top: none;
    }
    #belveb-landing-root .adm-detail-content {
        padding: 2px;
        position: relative;
    }
    #belveb-landing-root .adm-detail-title {
        background-color: #e0e8ea;
        text-align: center;
        color: #4b6267;
        padding: 4px 0;
        margin: 0;
        font-size: 14px;
        font-weight: bold;
        border-bottom: none;
    }
    #belveb-landing-root .adm-detail-content-table {
        width: 100%;
        border-spacing: 0;
    }
    #belveb-landing-root .adm-detail-content-cell-l {
        text-align: right;
        padding: 5px 4px 7px 0;
        width: 40%;
    }
    #belveb-landing-root .adm-detail-content-cell-r {
        padding: 5px 0 7px 4px;
    }
    #belveb-landing-root .adm-detail-valign-top {
        vertical-align: top;
    }
    #belveb-landing-root .deleted-button {
        position: absolute;
        right: 20px;
    }
</style>
<div id="belveb-landing-root"><?= $html ?></div>
<?php if ($buttons !== '') { ?>
<script>
BX.WindowManager.Get().SetButtons('<?= CUtil::JSEscape($buttons) ?>');
</script>
<?php } ?>
<?php
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin_js.php';
