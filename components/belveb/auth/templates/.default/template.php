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

$folder = $this->GetFolder();
$config = [
    'component' => (string) ($arResult['COMPONENT'] ?? 'belveb:auth'),
    'agreements' => $arResult['AGREEMENTS'] ?? [],
    'supportEmail' => (string) ($arResult['SUPPORT_EMAIL'] ?? ''),
    'backurl' => (string) ($arResult['BACK_URL'] ?? '/'),
    'count' => (string) GetMessage('BELVEB_AUTH_COUNT'),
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
            <a class="belveb-auth__close" :href="backurl">
                <img src="<?= htmlspecialcharsbx($folder) ?>/images/close.svg" width="24" height="24" alt="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_AUTH_CLOSE')) ?>">
            </a>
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
                    <div v-if="parent" class="belveb-auth__agreements">
                        <div class="belveb-auth__parent">
                            <label class="belveb-auth__check">
                                <input v-model="checked[parent.id]" type="checkbox" :required="children.length === 0">
                                <span class="belveb-auth__box"></span>
                                <span class="belveb-auth__text">
                                    <template v-if="parent.url && parent.link">{{ parent.before }}<a class="belveb-auth__link" :href="parent.url" target="_blank" rel="noopener noreferrer">{{ parent.link }}</a>{{ parent.after }}</template>
                                    <template v-else>{{ parent.before }}{{ parent.link }}{{ parent.after }}</template>
                                </span>
                            </label>
                            <button
                                v-if="children.length && checked[parent.id]"
                                type="button"
                                class="belveb-auth__count"
                                :aria-expanded="open ? 'true' : 'false'"
                                @click="open = !open"
                            >
                                <span>{{ countLabel }}</span>
                                <svg class="belveb-auth__chevron" :class="{ 'is-up': open }" width="11" height="11" viewBox="0 0 11 11" aria-hidden="true">
                                    <path d="M2 4l3.5 3.5L9 4" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>
                                </svg>
                            </button>
                        </div>
                        <div v-if="children.length && checked[parent.id] && open" class="belveb-auth__children">
                            <label v-for="item in children" :key="item.id" class="belveb-auth__check belveb-auth__check_child">
                                <input v-model="checked[item.id]" type="checkbox">
                                <span class="belveb-auth__box"></span>
                                <span class="belveb-auth__text">
                                    <template v-if="item.url && item.link">{{ item.before }}<a class="belveb-auth__link" :href="item.url" target="_blank" rel="noopener noreferrer">{{ item.link }}</a>{{ item.after }}</template>
                                    <template v-else>{{ item.before }}{{ item.link }}{{ item.after }}</template>
                                </span>
                            </label>
                        </div>
                    </div>
                    <button class="belveb-auth__submit" type="submit" :disabled="pending"><?= GetMessage('BELVEB_AUTH_SUBMIT') ?></button>
                    <p v-if="failed" class="belveb-auth__error">
                        <span><?= GetMessage('BELVEB_AUTH_ERROR_RETRY') ?></span>
                        <span v-if="supportEmail">
                            <?= GetMessage('BELVEB_AUTH_ERROR_HELP') ?>
                            <b><?= GetMessage('BELVEB_AUTH_ERROR_DEPT') ?></b>
                            <a class="belveb-auth__mail" :href="'mailto:' + supportEmail">{{ supportEmail }}</a>
                        </span>
                    </p>
                </form>
                <img
                    class="belveb-auth__hero"
                    src="<?= htmlspecialcharsbx($folder) ?>/images/hero.jpg"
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
