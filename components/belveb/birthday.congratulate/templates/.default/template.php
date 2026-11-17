<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */

use Bitrix\Main\UI\Extension;
use Bitrix\Main\Web\Json;

if (defined('BELVEB_BIRTHDAY_CONGRATULATE_COMPONENT')) {
    return;
}

define('BELVEB_BIRTHDAY_CONGRATULATE_COMPONENT', true);

Extension::load('ui.vue3');
$this->addExternalCss(SITE_TEMPLATE_PATH . '/js/modal/vue-final-modal.css');
$this->addExternalJs(SITE_TEMPLATE_PATH . '/js/modal/ready.js');

include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/modal.php';
include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/textarea.php';
include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/choice-chips.php';
include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/avatar-frame.php';

$keys = [
    'BELVEB_BIRTHDAY_MODAL_TITLE',
    'BELVEB_BIRTHDAY_MODAL_CLOSE',
    'BELVEB_BIRTHDAY_MESSAGE_LABEL',
    'BELVEB_BIRTHDAY_MESSAGE_PLACEHOLDER',
    'BELVEB_BIRTHDAY_PRESETS_LABEL',
    'BELVEB_BIRTHDAY_STICKERS_LABEL',
    'BELVEB_BIRTHDAY_CANCEL',
    'BELVEB_BIRTHDAY_DISCARD_TITLE',
    'BELVEB_BIRTHDAY_DISCARD_TEXT',
    'BELVEB_BIRTHDAY_DISCARD_BACK',
    'BELVEB_BIRTHDAY_SEND',
    'BELVEB_BIRTHDAY_SENDING',
    'BELVEB_BIRTHDAY_SENT',
    'BELVEB_BIRTHDAY_SENT_TEXT',
    'BELVEB_BIRTHDAY_SENT_DONE',
    'BELVEB_BIRTHDAY_SENT_TIMER',
    'BELVEB_BIRTHDAY_ERROR_INTERNAL',
];
$messages = [
    'BELVEB_MODAL_JS' => SITE_TEMPLATE_PATH . '/js/modal/vue-final-modal.js',
    'BELVEB_BIRTHDAY_CROSS' => SITE_TEMPLATE_PATH . '/images/icon-cross.svg',
    'BELVEB_BIRTHDAY_CANCEL_ICON' => SITE_TEMPLATE_PATH . '/images/birthday/icon-cancel.svg',
    'BELVEB_BIRTHDAY_SPIN' => SITE_TEMPLATE_PATH . '/images/birthday/icon-send-spin.png',
    'BELVEB_BIRTHDAY_SENT_ICON' => SITE_TEMPLATE_PATH . '/images/birthday/icon-sent-check.svg',
];
foreach ($keys as $key) {
    $messages[$key] = (string) GetMessage($key);
}
$config = [
    'component' => (string) ($arResult['COMPONENT'] ?? 'belveb:birthday.congratulate'),
    'stickers' => $arResult['STICKERS'] ?? [],
    'presets' => $arResult['PRESETS'] ?? [],
];
?>
<script>
BX.message(<?= Json::encode($messages) ?>);
BX.namespace('BelvebCongratulate');
BX.BelvebCongratulate.config = <?= Json::encode($config) ?>;
</script>
<?php
include __DIR__ . '/ui/congratulate.php';
