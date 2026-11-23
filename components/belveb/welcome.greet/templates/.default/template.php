<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */

use Bitrix\Main\UI\Extension;
use Bitrix\Main\Web\Json;

if (defined('BELVEB_WELCOME_GREET_COMPONENT')) {
    return;
}

define('BELVEB_WELCOME_GREET_COMPONENT', true);

Extension::load('ui.vue3');
$this->addExternalCss(SITE_TEMPLATE_PATH . '/js/modal/vue-final-modal.css');
$this->addExternalJs(SITE_TEMPLATE_PATH . '/js/modal/ready.js');

include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/modal.php';
include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/textarea.php';
include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/choice-chips.php';
include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/avatar-frame.php';

$keys = [
    'BELVEB_WELCOME_MODAL_TITLE',
    'BELVEB_WELCOME_MODAL_CLOSE',
    'BELVEB_WELCOME_HINT',
    'BELVEB_WELCOME_PLACEHOLDER',
    'BELVEB_WELCOME_PRESETS',
    'BELVEB_WELCOME_CANCEL',
    'BELVEB_WELCOME_SEND',
    'BELVEB_WELCOME_SENDING',
    'BELVEB_WELCOME_TOO_LONG',
    'BELVEB_WELCOME_DISCARD_TITLE',
    'BELVEB_WELCOME_DISCARD_BACK',
    'BELVEB_WELCOME_SENT',
    'BELVEB_WELCOME_SENT_DONE',
    'BELVEB_WELCOME_SENT_TIMER',
    'BELVEB_WELCOME_ERROR_INTERNAL',
];
$messages = [
    'BELVEB_MODAL_JS' => SITE_TEMPLATE_PATH . '/js/modal/vue-final-modal.js',
    'BELVEB_WELCOME_CROSS' => SITE_TEMPLATE_PATH . '/images/icon-cross.svg',
    'BELVEB_WELCOME_CANCEL_ICON' => SITE_TEMPLATE_PATH . '/images/birthday/icon-cancel.svg',
    'BELVEB_WELCOME_SENT_ICON' => SITE_TEMPLATE_PATH . '/images/birthday/icon-sent-check.svg',
];
foreach ($keys as $key) {
    $messages[$key] = (string) GetMessage($key);
}
$config = [
    'component' => (string) ($arResult['COMPONENT'] ?? 'belveb:welcome.greet'),
    'presets' => $arResult['PRESETS'] ?? [],
];
?>
<script>
BX.message(<?= Json::encode($messages) ?>);
BX.namespace('BelvebWelcome');
BX.BelvebWelcome.config = <?= Json::encode($config) ?>;
</script>
<?php
include __DIR__ . '/ui/greet.php';
