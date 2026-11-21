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
    'SLIDE_PREV', 'SLIDE_NEXT',
] as $code) {
    $messages['BELVEB_MEDIA_HOME_' . $code] = (string) GetMessage('BELVEB_MEDIA_HOME_' . $code);
}
$view = is_array($arResult['VIEW'] ?? null) ? $arResult['VIEW'] : ['status' => 'error'];
$payload = [
    'component' => (string) $arResult['COMPONENT'],
    'signed' => (string) $arResult['SIGNED'],
    'today' => (string) $arResult['TODAY'],
    'view' => $view + [
        'status' => 'error',
        'filtered' => false,
        'from' => '',
        'to' => '',
        'items' => [],
        'total' => 0,
        'foundWord' => '',
    ],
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
    <div id="media-home-root" aria-busy="true">
        <div class="media-home__head">
            <div class="media-home__brand">
                <span class="section-icon rounded-sm"><img src="<?= $iconGallery ?>" width="25" height="25" alt=""></span>
                <h2 id="media-home-title" class="section-title"><?= htmlspecialcharsbx($title) ?></h2>
            </div>
            <a class="media-home__all" href="<?= htmlspecialcharsbx($allUrl) ?>"><?= htmlspecialcharsbx($allLabel) ?></a>
        </div>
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
    </div>
    <script type="application/json" id="media-home-data"><?= Json::encode($payload) ?></script>
    <template id="media-home">
        <div>
            <div class="media-home__head">
                <div class="media-home__brand">
                    <span class="section-icon rounded-sm"><img src="<?= $iconGallery ?>" width="25" height="25" alt=""></span>
                    <h2 id="media-home-title" class="section-title">{{ text('BELVEB_MEDIA_HOME_TITLE') }}</h2>
                </div>
                <a class="media-home__all" href="<?= htmlspecialcharsbx($allUrl) ?>">{{ text('BELVEB_MEDIA_HOME_ALL') }}</a>
            </div>
            <p v-if="status === 'ready' && filtered" class="media-home__offset text-[18px] leading-[18px] tracking-[-0.8px] text-[rgba(13,12,84,0.7)]" aria-live="polite">
                {{ text('BELVEB_MEDIA_HOME_FOUND') }} <span class="font-bold">{{ total }}</span> {{ foundWord }}
            </p>
            <?php include __DIR__ . '/ui/states.php'; ?>
            <div v-else>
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
