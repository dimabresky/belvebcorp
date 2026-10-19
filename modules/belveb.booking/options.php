<?php

use Bitrix\Main\Config\Option;
use Bitrix\Main\Localization\Loc;

/** @global CMain $APPLICATION */
/** @global string $REQUEST_METHOD */

$moduleId = 'belveb.booking';
Loc::loadMessages(__FILE__);

$names = [
    'slot_step',
    'work_from',
    'work_to',
    'horizon_days',
    'max_duration',
    'min_duration',
    'cancel_before',
];

if ($REQUEST_METHOD === 'POST' && check_bitrix_sessid()) {
    foreach ($names as $name) {
        Option::set($moduleId, $name, trim((string) ($_POST[$name] ?? '')));
    }
}

$tabs = [[
    'DIV' => 'edit1',
    'TAB' => Loc::getMessage('BELVEB_BOOKING_OPTIONS_TAB'),
    'TITLE' => Loc::getMessage('BELVEB_BOOKING_OPTIONS_TITLE'),
]];
$tabControl = new CAdminTabControl('tabControl', $tabs);
$tabControl->Begin();
?>
<form method="post" action="<?= $APPLICATION->GetCurPage() ?>?mid=<?= htmlspecialcharsbx($moduleId) ?>&lang=<?= LANGUAGE_ID ?>">
    <?= bitrix_sessid_post() ?>
    <?php $tabControl->BeginNextTab(); ?>
    <?php foreach ($names as $name) { ?>
        <tr>
            <td width="40%"><?= Loc::getMessage('BELVEB_BOOKING_OPTION_' . strtoupper($name)) ?></td>
            <td width="60%">
                <input type="text" name="<?= htmlspecialcharsbx($name) ?>" value="<?= htmlspecialcharsbx(Option::get($moduleId, $name)) ?>" size="20">
            </td>
        </tr>
    <?php } ?>
    <?php $tabControl->Buttons(); ?>
    <input type="submit" name="save" value="<?= Loc::getMessage('BELVEB_BOOKING_OPTIONS_SAVE') ?>" class="adm-btn-save">
    <?php $tabControl->End(); ?>
</form>
