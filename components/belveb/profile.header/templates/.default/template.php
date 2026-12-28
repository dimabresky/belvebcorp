<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */

use Belveb\User\MobPhones;
use Belveb\User\WorkPhones;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Page\Asset;
use Bitrix\Main\UI\Extension;
use Bitrix\Main\Web\Json;

Extension::load('ui.vue3');
Asset::getInstance()->addCss(SITE_TEMPLATE_PATH . '/js/modal/vue-final-modal.css');
Asset::getInstance()->addCss(SITE_TEMPLATE_PATH . '/js/datepicker/datepicker.min.css');
Asset::getInstance()->addJs(SITE_TEMPLATE_PATH . '/js/datepicker/datepicker-full.min.js');
Asset::getInstance()->addJs(SITE_TEMPLATE_PATH . '/js/datepicker/datepicker-ru.js');
Asset::getInstance()->addJs(SITE_TEMPLATE_PATH . '/js/auth-consent-storage.js');
Asset::getInstance()->addJs(SITE_TEMPLATE_PATH . '/js/site-header-avatar.js');

$phrases = Loc::loadLanguageFile(__FILE__);
if (is_array($phrases) && $phrases !== []) {
    echo '<script>BX.message(' . Json::encode($phrases) . ')</script>';
}

$profile = is_array($arResult) ? $arResult : [];
$payload = [
    'card' => $profile,
    'canEdit' => !empty($profile['CAN_EDIT']),
    'instructionDownloadUrl' => (string) ($profile['INSTRUCTION_DOWNLOAD_URL'] ?? ''),
    'signedParameters' => (string) ($profile['SIGNED_PARAMETERS'] ?? ''),
    'saveUrl' => (string) ($profile['SAVE_URL'] ?? ''),
    'coverUrl' => (string) ($profile['COVER_URL'] ?? ''),
    'coverThemes' => is_array($profile['COVER_THEMES'] ?? null) ? $profile['COVER_THEMES'] : [],
    'maxBytes' => 5242880,
    'maxMobPhones' => MobPhones::MAX_COUNT,
    'mobPhonesReady' => MobPhones::storageReady(),
    'maxWorkPhones' => WorkPhones::MAX_COUNT,
    'workPhonesReady' => WorkPhones::storageReady(),
    'modalJs' => SITE_TEMPLATE_PATH . '/js/modal/vue-final-modal.js',
    'assets' => [
        'cover' => belvebTemplateImage('profile/cover.png'),
        'edit' => belvebTemplateImage('profile/icon-edit.svg'),
        'editDark' => belvebTemplateImage('profile/icon-edit-dark.svg'),
        'mail' => belvebTemplateImage('profile/icon-mail.svg'),
        'phone' => belvebTemplateImage('profile/icon-phone.svg'),
        'org' => belvebTemplateImage('profile/icon-org.svg'),
        'briefcase' => belvebTemplateImage('profile/icon-briefcase.svg'),
        'office' => belvebTemplateImage('profile/icon-office.svg'),
        'person' => belvebTemplateImage('profile/icon-person.svg'),
        'contacts' => belvebTemplateImage('profile/icon-contacts.svg'),
        'pin' => belvebTemplateImage('profile/icon-pin.svg'),
        'duties' => belvebTemplateImage('profile/icon-duties.svg'),
        'instruction' => belvebTemplateImage('profile/icon-instruction.svg'),
        'instructionMark' => belvebTemplateImage('profile/icon-instruction-mark.svg'),
        'download' => belvebTemplateImage('profile/icon-download.svg'),
        'birthday' => belvebTemplateImage('icon-birthday.svg'),
    ],
    'absenceIcons' => [
        'sick' => belvebTemplateImage('icon-absence-sick.svg'),
        'vacation' => belvebTemplateImage('icon-absence-vacation.svg'),
        'trip' => belvebTemplateImage('icon-absence-trip.svg'),
        'training' => belvebTemplateImage('icon-absence-training.svg'),
    ],
];

include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/avatar.php';
include __DIR__ . '/ui/card.php';
include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/modal.php';
?>
<template id="profile-header-root">
    <profile-header :payload="payload"></profile-header>
</template>
<div id="profile-header-app"></div>
<script>
BX.ready(function () {
    var payload = <?= Json::encode($payload) ?>;
    var started = false;
    var start = function () {
        if (started || !window.BX || !BX.Vue3 || !BX.Vue3.BitrixVue) {
            return;
        }
        started = true;
        payload.modal = !!(BX.BelvebModal && BX.BelvebModal.install);
        var bitrixVue = BX.Vue3.BitrixVue;
        var app = bitrixVue.createApp({
            data: function () {
                return {payload: payload};
            },
            template: '#profile-header-root',
        });
        Object.keys(bitrixVue.components).forEach(function (name) {
            app.component(name, bitrixVue.getMutableComponent(name));
        });
        if (BX.BelvebModal) {
            BX.BelvebModal.install(app);
        }
        app.mount('#profile-header-app');
    };
    var loadModal = function () {
        if (BX.BelvebModal || !payload.modalJs) {
            start();
            return;
        }
        BX.load([payload.modalJs], start, document, start);
    };
    loadModal();
});
</script>
