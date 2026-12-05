<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */

use Bitrix\Main\UI\Extension;
use Bitrix\Main\Web\Json;

Extension::load('ui.vue3');

$guest = !empty($arResult['GUEST']);
$listUrl = (string) ($arResult['LIST_URL'] ?? '/departments/');
$authUrl = (string) ($arResult['AUTH_URL'] ?? '/auth/?backurl=' . rawurlencode('/'));
$usersIcon = belvebTemplateImage('icon-users.svg');
$searchIcon = belvebTemplateImage('icon-search-dept.svg');
$lockIcon = '/local/components/belveb/home.employees/templates/.default/images/icon-lock.svg';
$enterIcon = '/local/components/belveb/home.employees/templates/.default/images/icon-enter.svg';
$errorIcon = '/local/components/belveb/media.home/templates/.default/images/icon-error.svg';
$icons = [
    ['src' => belvebTemplateImage('icon-dept-hr.svg'), 'width' => 32, 'height' => 30],
    ['src' => belvebTemplateImage('icon-dept-it.svg'), 'width' => 30, 'height' => 30],
    ['src' => belvebTemplateImage('icon-dept-retail.svg'), 'width' => 34, 'height' => 34],
    ['src' => belvebTemplateImage('icon-dept-security.svg'), 'width' => 30, 'height' => 30],
    ['src' => belvebTemplateImage('icon-dept-legal.svg'), 'width' => 32, 'height' => 32],
    ['src' => belvebTemplateImage('icon-dept-support.svg'), 'width' => 30, 'height' => 30],
    ['src' => belvebTemplateImage('icon-dept-accounting.svg'), 'width' => 29, 'height' => 29],
    ['src' => belvebTemplateImage('icon-dept-marketing.svg'), 'width' => 30, 'height' => 30],
];

$codes = [
    'TITLE', 'SEARCH', 'SEARCH_LABEL', 'SEARCH_SUBMIT', 'CLEAR', 'ALL', 'EMPTY', 'NONE',
    'ERROR_TITLE', 'ERROR_TEXT', 'RETRY', 'DENIED_TITLE', 'DENIED_TEXT', 'LOGIN',
];
$messages = [];
foreach ($codes as $code) {
    $messages['BELVEB_DEPARTMENTS_HOME_' . $code] = (string) GetMessage('BELVEB_DEPARTMENTS_HOME_' . $code);
}

$payload = [
    'component' => (string) ($arResult['COMPONENT'] ?? 'belveb:departments.home'),
    'signed' => (string) ($arResult['SIGNED'] ?? ''),
    'guest' => $guest,
    'listUrl' => $listUrl,
    'authUrl' => $authUrl,
    'icons' => $icons,
    'lockIcon' => $lockIcon,
    'enterIcon' => $enterIcon,
    'errorIcon' => $errorIcon,
];
?>
<section class="card belveb-home-departments" aria-labelledby="departments-title">
    <script>
    BX.message(<?= Json::encode($messages) ?>);
    </script>
    <div id="departments-home-root" <?= $guest ? '' : 'aria-busy="true"' ?>>
        <div class="belveb-home-departments__head">
            <div class="belveb-home-departments__intro">
                <div class="belveb-home-departments__brand">
                    <span class="section-icon"><img src="<?= htmlspecialcharsbx($usersIcon) ?>" width="22" height="22" alt=""></span>
                    <h2 id="departments-title" class="section-title"><?= GetMessage('BELVEB_DEPARTMENTS_HOME_TITLE') ?></h2>
                </div>
                <form class="belveb-home-departments__search<?= $guest ? ' is-off' : '' ?>" action="#" method="get">
                    <input type="search" placeholder="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_DEPARTMENTS_HOME_SEARCH')) ?>" aria-label="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_DEPARTMENTS_HOME_SEARCH_LABEL')) ?>" <?= $guest ? 'disabled' : '' ?>>
                    <button type="submit" aria-label="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_DEPARTMENTS_HOME_SEARCH_SUBMIT')) ?>" <?= $guest ? 'disabled' : '' ?>>
                        <img src="<?= htmlspecialcharsbx($searchIcon) ?>" width="17" height="17" alt="">
                    </button>
                </form>
            </div>
            <?php if ($guest) { ?>
                <button type="button" class="belveb-home-departments__all is-locked" disabled>
                    <img src="<?= htmlspecialcharsbx($lockIcon) ?>" width="16" height="16" alt="">
                    <?= GetMessage('BELVEB_DEPARTMENTS_HOME_ALL') ?>
                </button>
            <?php } else { ?>
                <a class="belveb-home-departments__all" href="<?= htmlspecialcharsbx($listUrl) ?>"><?= GetMessage('BELVEB_DEPARTMENTS_HOME_ALL') ?></a>
            <?php } ?>
        </div>
        <?php if ($guest) { ?>
            <div class="belveb-home-departments__plate">
                <span class="belveb-home-departments__lock"><img src="<?= htmlspecialcharsbx($lockIcon) ?>" width="22" height="22" alt=""></span>
                <span class="belveb-home-departments__plate-copy">
                    <span class="belveb-home-departments__plate-title"><?= GetMessage('BELVEB_DEPARTMENTS_HOME_DENIED_TITLE') ?></span>
                    <span class="belveb-home-departments__plate-text"><?= GetMessage('BELVEB_DEPARTMENTS_HOME_DENIED_TEXT') ?></span>
                </span>
                <a class="btn btn-primary h-10 shrink-0 gap-1 rounded-[10px] px-3 text-[20px]" href="<?= htmlspecialcharsbx($authUrl) ?>">
                    <img src="<?= htmlspecialcharsbx($enterIcon) ?>" width="25" height="25" alt="">
                    <?= GetMessage('BELVEB_DEPARTMENTS_HOME_LOGIN') ?>
                </a>
            </div>
            <div class="belveb-home-departments__cards is-inert" aria-hidden="true">
                <?php for ($n = 0; $n < 8; $n++) { ?>
                    <div class="belveb-home-departments__card is-ghost">
                        <span class="belveb-home-departments__bar is-tile"></span>
                        <span class="belveb-home-departments__copy">
                            <span class="belveb-home-departments__bar is-name"></span>
                            <span class="belveb-home-departments__bar is-count"></span>
                        </span>
                    </div>
                <?php } ?>
            </div>
        <?php } else { ?>
            <div class="belveb-home-departments__cards" aria-hidden="true">
                <?php for ($n = 0; $n < 8; $n++) { ?>
                    <div class="belveb-home-departments__card is-skel">
                        <span class="belveb-home-departments__bar is-tile"></span>
                        <span class="belveb-home-departments__copy">
                            <span class="belveb-home-departments__bar is-line"></span>
                            <span class="belveb-home-departments__bar is-line is-short"></span>
                        </span>
                    </div>
                <?php } ?>
            </div>
        <?php } ?>
    </div>
    <script type="application/json" id="departments-home-data"><?= Json::encode($payload) ?></script>
    <template id="departments-home">
        <div :aria-busy="status === 'loading' ? 'true' : 'false'">
            <div class="belveb-home-departments__head">
                <div class="belveb-home-departments__intro">
                    <div class="belveb-home-departments__brand">
                        <span class="section-icon"><img src="<?= htmlspecialcharsbx($usersIcon) ?>" width="22" height="22" alt=""></span>
                        <h2 id="departments-title" class="section-title">{{ text('BELVEB_DEPARTMENTS_HOME_TITLE') }}</h2>
                    </div>
                    <form class="belveb-home-departments__search" :class="{ 'is-off': searchOff }" action="#" method="get" @submit.prevent="openSingle">
                        <input
                            ref="query"
                            type="search"
                            :value="q"
                            :placeholder="text('BELVEB_DEPARTMENTS_HOME_SEARCH')"
                            :aria-label="text('BELVEB_DEPARTMENTS_HOME_SEARCH_LABEL')"
                            :disabled="searchOff"
                            autocomplete="off"
                            maxlength="100"
                            @input="onSearch($event.target.value)"
                            @keydown.esc.prevent="clear"
                        >
                        <button v-if="q && !searchOff" type="button" class="belveb-home-departments__clear" :aria-label="text('BELVEB_DEPARTMENTS_HOME_CLEAR')" @click="clear">×</button>
                        <button type="submit" :aria-label="text('BELVEB_DEPARTMENTS_HOME_SEARCH_SUBMIT')" :disabled="searchOff">
                            <img src="<?= htmlspecialcharsbx($searchIcon) ?>" width="17" height="17" alt="">
                        </button>
                    </form>
                </div>
                <a v-if="status !== 'denied'" class="belveb-home-departments__all" :href="listUrl">{{ text('BELVEB_DEPARTMENTS_HOME_ALL') }}</a>
                <button v-else type="button" class="belveb-home-departments__all is-locked" @click="nudge">
                    <img :src="lockIcon" width="16" height="16" alt="">
                    {{ text('BELVEB_DEPARTMENTS_HOME_ALL') }}
                </button>
            </div>
            <div v-if="status === 'denied'" class="belveb-home-departments__plate" :class="{ 'is-hot': hot }">
                <span class="belveb-home-departments__lock"><img :src="lockIcon" width="22" height="22" alt=""></span>
                <span class="belveb-home-departments__plate-copy">
                    <span class="belveb-home-departments__plate-title">{{ text('BELVEB_DEPARTMENTS_HOME_DENIED_TITLE') }}</span>
                    <span class="belveb-home-departments__plate-text">{{ text('BELVEB_DEPARTMENTS_HOME_DENIED_TEXT') }}</span>
                </span>
                <a class="btn btn-primary h-10 shrink-0 gap-1 rounded-[10px] px-3 text-[20px]" :href="authUrl">
                    <img :src="enterIcon" width="25" height="25" alt="">
                    {{ text('BELVEB_DEPARTMENTS_HOME_LOGIN') }}
                </a>
            </div>
            <div v-if="status === 'loading'" class="belveb-home-departments__cards" aria-hidden="true">
                <div v-for="n in 8" :key="n" class="belveb-home-departments__card is-skel">
                    <span class="belveb-home-departments__bar is-tile"></span>
                    <span class="belveb-home-departments__copy">
                        <span class="belveb-home-departments__bar is-line"></span>
                        <span class="belveb-home-departments__bar is-line is-short"></span>
                    </span>
                </div>
            </div>
            <div v-if="spinning && status === 'loading'" class="belveb-home-departments__error">
                <button type="button" class="belveb-home-departments__retry" disabled>
                    <span class="belveb-home-departments__spin" aria-hidden="true"></span>
                    <span class="sr-only">{{ text('BELVEB_DEPARTMENTS_HOME_RETRY') }}</span>
                </button>
            </div>
            <div v-else-if="status === 'error'" class="belveb-home-departments__error" role="alert">
                <span class="belveb-home-departments__error-icon"><img :src="errorIcon" width="30" height="30" alt=""></span>
                <p class="belveb-home-departments__error-title">{{ text('BELVEB_DEPARTMENTS_HOME_ERROR_TITLE') }}</p>
                <p class="belveb-home-departments__error-text">{{ text('BELVEB_DEPARTMENTS_HOME_ERROR_TEXT') }}</p>
                <button type="button" class="belveb-home-departments__retry" @click="retry">{{ text('BELVEB_DEPARTMENTS_HOME_RETRY') }}</button>
            </div>
            <p v-else-if="status === 'ready' && !items.length && !q" class="belveb-home-departments__empty" role="status">{{ text('BELVEB_DEPARTMENTS_HOME_EMPTY') }}</p>
            <p v-else-if="status === 'ready' && !items.length && q" class="belveb-home-departments__empty" role="status">{{ text('BELVEB_DEPARTMENTS_HOME_NONE') }}</p>
            <div v-else-if="status === 'ready'" class="belveb-home-departments__cards">
                <a v-for="item in items" :key="item.id" class="belveb-home-departments__card" :href="item.url">
                    <span class="dept-tile"><img v-if="item.icon" :src="item.icon.src" :width="item.icon.width" :height="item.icon.height" alt=""></span>
                    <span class="belveb-home-departments__copy">
                        <span class="belveb-home-departments__name">{{ item.name }}</span>
                        <span class="belveb-home-departments__count">{{ item.count }}</span>
                    </span>
                </a>
            </div>
            <div v-else-if="status === 'denied'" class="belveb-home-departments__cards is-inert" aria-hidden="true">
                <div v-for="n in 8" :key="n" class="belveb-home-departments__card is-ghost">
                    <span class="belveb-home-departments__bar is-tile"></span>
                    <span class="belveb-home-departments__copy">
                        <span class="belveb-home-departments__bar is-name"></span>
                        <span class="belveb-home-departments__bar is-count"></span>
                    </span>
                </div>
            </div>
        </div>
    </template>
</section>
