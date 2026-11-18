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
    'TITLE', 'DATE_LABEL', 'DATE_PLACEHOLDER', 'DATE_FROM', 'DATE_TO', 'DATE_ERROR', 'APPLY', 'FOUND',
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
$iconCalendar = belvebTemplateImage('icon-calendar-input.svg');
$title = (string) GetMessage('BELVEB_MEDIA_HOME_TITLE');
?>
<section class="card py-[23px] pl-[31px] pr-[31px]" aria-labelledby="media-home-title">
    <script>
    BX.message(<?= Json::encode($messages) ?>);
    </script>
    <div id="media-home-root" aria-busy="true">
        <div class="flex items-center gap-[25px]">
            <span class="section-icon rounded-sm"><img src="<?= $iconGallery ?>" width="25" height="25" alt=""></span>
            <h2 id="media-home-title" class="section-title"><?= htmlspecialcharsbx($title) ?></h2>
        </div>
        <div class="mt-[10px] flex flex-wrap items-end gap-[19px]">
            <label class="block">
                <span class="text-[20px] font-medium leading-normal text-[var(--color-heading)]"><?= htmlspecialcharsbx((string) GetMessage('BELVEB_MEDIA_HOME_DATE_LABEL')) ?></span>
                <span class="mt-1 flex h-[45px] w-[340px] shrink-0 items-center justify-between rounded-md border border-[var(--color-border)] px-3 text-[18px] leading-5 tracking-[-0.144px] text-[var(--color-muted)]">
                    <?= htmlspecialcharsbx((string) GetMessage('BELVEB_MEDIA_HOME_DATE_PLACEHOLDER')) ?>
                    <img src="<?= $iconCalendar ?>" width="20" height="20" alt="">
                </span>
            </label>
            <button class="btn h-[45px] w-[140px] shrink-0 rounded-md border border-[var(--color-primary)] px-3 text-[20px] font-medium leading-5 text-[var(--color-primary)] opacity-40" type="button" disabled><?= htmlspecialcharsbx((string) GetMessage('BELVEB_MEDIA_HOME_APPLY')) ?></button>
        </div>
        <div class="mt-4 flex flex-wrap items-stretch gap-[10px]">
            <?php for ($n = 0; $n < 4; $n++) { ?>
                <article class="event-card h-full w-[230px] shrink-0 grow-0">
                    <div class="event-card-media animate-pulse bg-gray-100"></div>
                    <div class="event-card-body min-h-[160px] px-[15px] py-[10px]">
                        <div class="h-[15px] w-4/5 animate-pulse rounded bg-gray-100"></div>
                        <div class="mt-[10px] h-[11px] w-3/5 animate-pulse rounded bg-gray-100"></div>
                        <div class="mt-[10px] h-[11px] w-2/3 animate-pulse rounded bg-gray-100"></div>
                        <div class="mt-auto h-10 w-full animate-pulse rounded-md bg-gray-100"></div>
                    </div>
                </article>
            <?php } ?>
        </div>
    </div>
    <script type="application/json" id="media-home-data"><?= Json::encode($payload) ?></script>
    <template id="media-home">
        <div>
            <div class="flex items-center gap-[25px]">
                <span class="section-icon rounded-sm"><img src="<?= $iconGallery ?>" width="25" height="25" alt=""></span>
                <h2 id="media-home-title" class="section-title">{{ text('BELVEB_MEDIA_HOME_TITLE') }}</h2>
            </div>
            <form class="mt-[10px] flex flex-wrap items-end gap-[19px]" action="#" method="get" @submit.prevent="apply">
                <label class="block">
                    <span id="media-home-date-label" class="text-[20px] font-medium leading-normal text-[var(--color-heading)]">{{ text('BELVEB_MEDIA_HOME_DATE_LABEL') }}</span>
                    <span class="mt-1 block">
                        <ui-date-range
                            ref="dates"
                            variant="field"
                            :from="pending.from"
                            :to="pending.to"
                            :max="today"
                            :error="dateError"
                            :labels="dateLabels"
                            @change="onDates"
                            @clear="onDatesClear"
                        ></ui-date-range>
                    </span>
                </label>
                <button
                    class="btn h-[45px] w-[140px] shrink-0 rounded-md border border-[var(--color-primary)] px-3 text-[20px] font-medium leading-5 text-[var(--color-primary)] hover:bg-tint focus-visible:bg-tint disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:bg-transparent"
                    type="submit"
                    :disabled="!canApply"
                >{{ text('BELVEB_MEDIA_HOME_APPLY') }}</button>
            </form>
            <p v-if="status === 'ready' && filtered" class="mt-[10px] text-[18px] leading-[18px] tracking-[-0.8px] text-[rgba(13,12,84,0.7)]" aria-live="polite">
                {{ text('BELVEB_MEDIA_HOME_FOUND') }} <span class="font-bold">{{ total }}</span> {{ foundWord }}
            </p>
            <?php include __DIR__ . '/ui/states.php'; ?>
            <div v-else>
                <div v-if="items.length > 4" :key="swiperKey" ref="swiper" class="swiper media-home-track mt-4">
                    <div class="swiper-wrapper">
                        <div v-for="card in items" :key="card.id" class="swiper-slide">
                            <media-home-card :card="card" :button="text('BELVEB_MEDIA_HOME_GALLERY')"></media-home-card>
                        </div>
                    </div>
                </div>
                <div v-else class="media-home-track mt-4 flex flex-wrap items-stretch gap-[10px]">
                    <media-home-card v-for="card in items" :key="card.id" :card="card" :button="text('BELVEB_MEDIA_HOME_GALLERY')"></media-home-card>
                </div>
            </div>
        </div>
    </template>
</section>
