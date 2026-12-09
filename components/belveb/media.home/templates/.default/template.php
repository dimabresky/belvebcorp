<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */
/** @var string $templateFolder */

use Bitrix\Main\UI\Extension;
use Bitrix\Main\Web\Json;

Extension::load('ui.vue3');
$this->addExternalCss(SITE_TEMPLATE_PATH . '/js/swiper/swiper-bundle.min.css');
$this->addExternalJs(SITE_TEMPLATE_PATH . '/js/swiper/swiper-bundle.min.js');
$this->addExternalCss(SITE_TEMPLATE_PATH . '/js/datepicker/datepicker.min.css');
$this->addExternalJs(SITE_TEMPLATE_PATH . '/js/datepicker/datepicker-full.min.js');
$this->addExternalJs(SITE_TEMPLATE_PATH . '/js/datepicker/datepicker-ru.js');

include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/date-range.php';
include __DIR__ . '/ui/card.php';

$messages = [];
foreach ([
    'TITLE', 'ALL', 'DATE_LABEL', 'DATE_PLACEHOLDER', 'DATE_FROM', 'DATE_TO', 'DATE_ERROR', 'APPLY', 'FOUND',
    'GALLERY', 'EMPTY_TITLE', 'EMPTY_TEXT', 'NONE_TEXT', 'RESET', 'ERROR_TITLE', 'ERROR_TEXT', 'RETRY',
    'DENIED_TITLE', 'DENIED_TEXT', 'LOGIN',
    'SLIDE_PREV', 'SLIDE_NEXT',
] as $code) {
    $messages['BELVEB_MEDIA_HOME_' . $code] = (string) GetMessage('BELVEB_MEDIA_HOME_' . $code);
}

$guest = !empty($arResult['GUEST']);
$authUrl = (string) ($arResult['AUTH_URL'] ?? '/auth/?backurl=' . rawurlencode('/'));
$lockIcon = '/local/components/belveb/home.employees/templates/.default/images/icon-lock.svg';
$enterIcon = '/local/components/belveb/home.employees/templates/.default/images/icon-enter.svg';
$view = is_array($arResult['VIEW'] ?? null) ? $arResult['VIEW'] : ['status' => 'error'];
$emptyView = [
    'status' => $guest ? 'denied' : 'error',
    'filtered' => false,
    'from' => '',
    'to' => '',
    'items' => [],
    'total' => 0,
    'foundWord' => '',
];
$payload = [
    'component' => (string) $arResult['COMPONENT'],
    'signed' => (string) $arResult['SIGNED'],
    'today' => (string) $arResult['TODAY'],
    'guest' => $guest,
    'authUrl' => $authUrl,
    'lockIcon' => $lockIcon,
    'enterIcon' => $enterIcon,
    'view' => $guest ? $emptyView : ($view + $emptyView),
];
$iconGallery = belvebTemplateImage('icon-gallery.svg');
$title = (string) GetMessage('BELVEB_MEDIA_HOME_TITLE');
$allLabel = (string) GetMessage('BELVEB_MEDIA_HOME_ALL');
$allUrl = \Belveb\Media\Card::BASE_URL;
?>
<section class="card media-home" aria-labelledby="media-home-title">
    <script>
    BX.message(<?= Json::encode($messages) ?>);
    </script>
    <div id="media-home-root" <?= $guest ? '' : 'aria-busy="true"' ?>>
        <div class="media-home__head">
            <div class="media-home__brand">
                <span class="section-icon rounded-sm"><img src="<?= $iconGallery ?>" width="25" height="25" alt=""></span>
                <h2 id="media-home-title" class="section-title"><?= htmlspecialcharsbx($title) ?></h2>
            </div>
            <?php if ($guest) { ?>
                <button type="button" class="media-home__all is-locked" disabled>
                    <img src="<?= htmlspecialcharsbx($lockIcon) ?>" width="16" height="16" alt="">
                    <?= GetMessage('BELVEB_MEDIA_HOME_ALL') ?>
                </button>
            <?php } else { ?>
                <a class="media-home__all" href="<?= htmlspecialcharsbx($allUrl) ?>"><?= htmlspecialcharsbx($allLabel) ?></a>
            <?php } ?>
        </div>
        <?php if ($guest) { ?>
            <div class="media-home__plate">
                <span class="media-home__lock"><img src="<?= htmlspecialcharsbx($lockIcon) ?>" width="22" height="22" alt=""></span>
                <span class="media-home__plate-copy">
                    <span class="media-home__plate-title"><?= GetMessage('BELVEB_MEDIA_HOME_DENIED_TITLE') ?></span>
                    <span class="media-home__plate-text"><?= GetMessage('BELVEB_MEDIA_HOME_DENIED_TEXT') ?></span>
                </span>
                <a class="btn btn-primary h-10 shrink-0 gap-1 rounded-[10px] px-3 text-[20px]" href="<?= htmlspecialcharsbx($authUrl) ?>">
                    <img src="<?= htmlspecialcharsbx($enterIcon) ?>" width="25" height="25" alt="">
                    <?= GetMessage('BELVEB_MEDIA_HOME_LOGIN') ?>
                </a>
            </div>
            <div class="media-home__offset media-home__cards is-inert" aria-hidden="true">
                <?php for ($n = 0; $n < 4; $n++) { ?>
                    <article class="event-card is-ghost">
                        <div class="event-card-media media-home__bar is-media"></div>
                        <div class="event-card-body">
                            <span class="media-home__bar is-title"></span>
                            <span class="media-home__bar is-line"></span>
                            <span class="media-home__bar is-line is-short"></span>
                            <span class="media-home__bar is-button"></span>
                        </div>
                    </article>
                <?php } ?>
            </div>
        <?php } else { ?>
            <div class="media-home__offset media-home__cards">
                <?php for ($n = 0; $n < 4; $n++) { ?>
                    <article class="event-card">
                        <div class="event-card-media animate-pulse bg-gray-100"></div>
                        <div class="event-card-body">
                            <div class="h-[15px] w-4/5 animate-pulse rounded bg-gray-100"></div>
                            <div class="h-[11px] w-3/5 animate-pulse rounded bg-gray-100"></div>
                            <div class="h-[11px] w-2/3 animate-pulse rounded bg-gray-100"></div>
                            <div class="mt-auto h-10 w-full animate-pulse rounded-md bg-gray-100"></div>
                        </div>
                    </article>
                <?php } ?>
            </div>
        <?php } ?>
    </div>
    <script type="application/json" id="media-home-data"><?= Json::encode($payload) ?></script>
    <template id="media-home">
        <div :aria-busy="status === 'loading' ? 'true' : 'false'">
            <div class="media-home__head">
                <div class="media-home__brand">
                    <span class="section-icon rounded-sm"><img src="<?= $iconGallery ?>" width="25" height="25" alt=""></span>
                    <h2 id="media-home-title" class="section-title">{{ text('BELVEB_MEDIA_HOME_TITLE') }}</h2>
                </div>
                <a v-if="status !== 'denied'" class="media-home__all" href="<?= htmlspecialcharsbx($allUrl) ?>">{{ text('BELVEB_MEDIA_HOME_ALL') }}</a>
                <button v-else type="button" class="media-home__all is-locked" @click="nudge">
                    <img :src="lockIcon" width="16" height="16" alt="">
                    {{ text('BELVEB_MEDIA_HOME_ALL') }}
                </button>
            </div>
            <div v-if="status === 'denied'" class="media-home__plate" :class="{ 'is-hot': hot }">
                <span class="media-home__lock"><img :src="lockIcon" width="22" height="22" alt=""></span>
                <span class="media-home__plate-copy">
                    <span class="media-home__plate-title">{{ text('BELVEB_MEDIA_HOME_DENIED_TITLE') }}</span>
                    <span class="media-home__plate-text">{{ text('BELVEB_MEDIA_HOME_DENIED_TEXT') }}</span>
                </span>
                <a class="btn btn-primary h-10 shrink-0 gap-1 rounded-[10px] px-3 text-[20px]" :href="authUrl">
                    <img :src="enterIcon" width="25" height="25" alt="">
                    {{ text('BELVEB_MEDIA_HOME_LOGIN') }}
                </a>
            </div>
            <p v-if="status === 'ready' && filtered" class="media-home__offset text-[18px] leading-[18px] tracking-[-0.8px] text-[rgba(13,12,84,0.7)]" aria-live="polite">
                {{ text('BELVEB_MEDIA_HOME_FOUND') }} <span class="font-bold">{{ total }}</span> {{ foundWord }}
            </p>
            <?php include __DIR__ . '/ui/states.php'; ?>
            <div v-else-if="status === 'denied'" class="media-home__offset media-home__cards is-inert" aria-hidden="true">
                <article v-for="n in 4" :key="n" class="event-card is-ghost">
                    <div class="event-card-media media-home__bar is-media"></div>
                    <div class="event-card-body">
                        <span class="media-home__bar is-title"></span>
                        <span class="media-home__bar is-line"></span>
                        <span class="media-home__bar is-line is-short"></span>
                        <span class="media-home__bar is-button"></span>
                    </div>
                </article>
            </div>
            <div v-else-if="status === 'ready'">
                <div v-if="items.length > 4" :key="swiperKey" ref="swiper" class="swiper media-home-track media-home__offset">
                    <div class="swiper-wrapper">
                        <div v-for="card in items" :key="card.id" class="swiper-slide">
                            <media-home-card :card="card" :button="text('BELVEB_MEDIA_HOME_GALLERY')"></media-home-card>
                        </div>
                    </div>
                </div>
                <div v-else class="media-home-track media-home__offset media-home__cards">
                    <media-home-card v-for="card in items" :key="card.id" :card="card" :button="text('BELVEB_MEDIA_HOME_GALLERY')"></media-home-card>
                </div>
            </div>
        </div>
    </template>
</section>