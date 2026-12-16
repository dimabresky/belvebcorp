<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */
/** @global CMain $APPLICATION */

use Bitrix\Main\Page\Asset;
use Bitrix\Main\UI\Extension;
use Bitrix\Main\Web\Json;

Extension::load('ui.vue3');
Asset::getInstance()->addCss(SITE_TEMPLATE_PATH . '/styles.css');
$this->addExternalJs(SITE_TEMPLATE_PATH . '/js/auth-consent-storage.js');

$folder = $this->GetFolder();
$config = [
    'component' => (string) ($arResult['COMPONENT'] ?? 'belveb:auth'),
    'agreements' => $arResult['AGREEMENTS'] ?? [],
    'supportEmail' => (string) ($arResult['SUPPORT_EMAIL'] ?? ''),
    'backurl' => (string) ($arResult['BACK_URL'] ?? '/'),
];
?>
<!DOCTYPE html>
<html lang="<?= LANGUAGE_ID ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php $APPLICATION->ShowTitle(); ?></title>
    <?php $APPLICATION->ShowHead(); ?>
</head>
<body class="belveb-auth-page">
<div id="belveb-auth"></div>
<template id="belveb-auth-form">
    <div class="belveb-auth">
        <div class="belveb-auth__card">
            <div class="belveb-auth__body">
                <form class="belveb-auth__form" @submit.prevent="submit">
                    <h1 class="belveb-auth__title"><?= GetMessage('BELVEB_AUTH_TITLE') ?></h1>
                    <p class="belveb-auth__lead"><?= GetMessage('BELVEB_AUTH_LEAD') ?></p>
                    <label class="belveb-auth__field">
                        <span class="belveb-auth__name"><?= GetMessage('BELVEB_AUTH_LOGIN') ?></span>
                        <input
                            v-model="login"
                            class="belveb-auth__input"
                            type="text"
                            name="login"
                            autocomplete="username"
                            required
                            placeholder="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_AUTH_LOGIN_PLACEHOLDER')) ?>"
                        >
                    </label>
                    <label class="belveb-auth__field">
                        <span class="belveb-auth__name"><?= GetMessage('BELVEB_AUTH_PASSWORD') ?></span>
                        <input
                            v-model="password"
                            class="belveb-auth__input"
                            :class="{ 'is-invalid': failed }"
                            type="password"
                            name="password"
                            autocomplete="current-password"
                            required
                            :aria-invalid="failed ? 'true' : 'false'"
                        >
                    </label>
                    <div v-if="agreements.length" class="belveb-auth__agreements">
                        <p class="belveb-auth__intro">
                            <?= GetMessage('BELVEB_AUTH_GATE_BEFORE') ?>
                            <a class="belveb-auth__link" href="#" @click.prevent="onTermsClick"><?= GetMessage('BELVEB_AUTH_GATE_LINK') ?></a><?= GetMessage('BELVEB_AUTH_GATE_AFTER') ?>
                        </p>
                        <div class="belveb-auth__consent-list">
                            <div
                                v-for="item in agreements"
                                :key="item.id"
                                class="belveb-auth__consent-row"
                            >
                                <p class="belveb-auth__consent-label" :id="'belveb-auth-consent-' + (item.code || item.role)">
                                    {{ item.authLabel || item.label }}
                                </p>
                                <div class="belveb-auth__consent-switch">
                                    <input
                                        v-model="checked[item.id]"
                                        type="checkbox"
                                        class="belveb-auth__consent-input"
                                        tabindex="-1"
                                        :data-consent="item.code || ('id-' + item.id)"
                                    >
                                    <button
                                        type="button"
                                        class="belveb-auth__switch"
                                        :class="{ 'is-on': checked[item.id] }"
                                        role="switch"
                                        :aria-checked="checked[item.id] ? 'true' : 'false'"
                                        :aria-labelledby="'belveb-auth-consent-' + (item.code || item.role)"
                                        @click="toggleConsent(item.id)"
                                    >
                                        <span class="belveb-auth__switch-knob"></span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <button class="belveb-auth__submit" type="submit" :disabled="pending"><?= GetMessage('BELVEB_AUTH_SUBMIT') ?></button>
                    <p v-if="failed" class="belveb-auth__error">
                        <span><?= GetMessage('BELVEB_AUTH_ERROR_RETRY') ?></span>
                        <span>
                            <?= GetMessage('BELVEB_AUTH_ERROR_HELP') ?>
                            <b><?= GetMessage('BELVEB_AUTH_ERROR_DEPT') ?></b>
                            <a v-if="supportEmail" class="belveb-auth__mail" :href="'mailto:' + supportEmail">{{ supportEmail }}</a>
                        </span>
                    </p>
                </form>
                <img
                    class="belveb-auth__hero"
                    src="<?= htmlspecialcharsbx($folder) ?>/images/login-brand-hero.jpg"
                    width="505"
                    height="565"
                    alt=""
                >
            </div>
        </div>
    </div>
</template>
<script type="application/json" id="belveb-auth-data"><?= Json::encode($config, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
</body>
</html>
