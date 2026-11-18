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

include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/calendar.php';
include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/pager.php';
include __DIR__ . '/ui/card.php';

$messages = [];
foreach ([
    'TITLE', 'SEARCH_LABEL', 'SEARCH_PLACEHOLDER', 'SEARCH_ERROR', 'SEARCH_CLEAR', 'DATE_LABEL', 'DATE_PLACEHOLDER',
    'DATE_ERROR', 'TYPE_LABEL', 'TYPE_ALL', 'LATEST', 'ALL', 'FOUND', 'BUTTON_GALLERY', 'BUTTON_PHOTOS',
    'EMPTY_TITLE', 'EMPTY_TEXT', 'ERROR_TITLE', 'ERROR_TEXT', 'RETRY', 'NOTHING_TITLE', 'NOTHING_TEXT',
    'NODAY_TITLE', 'NODAYS_TITLE', 'NODAY_TEXT', 'RESET', 'PAGER_NAV', 'PAGER_PREV', 'PAGER_NEXT',
] as $code) {
    $messages['BELVEB_MEDIA_LIST_' . $code] = (string) GetMessage('BELVEB_MEDIA_LIST_' . $code);
}
$labels = [
    'prev' => (string) GetMessage('BELVEB_MEDIA_LIST_CAL_PREV'),
    'next' => (string) GetMessage('BELVEB_MEDIA_LIST_CAL_NEXT'),
    'lastWeek' => (string) GetMessage('BELVEB_MEDIA_LIST_CAL_WEEK'),
    'lastMonth' => (string) GetMessage('BELVEB_MEDIA_LIST_CAL_MONTH'),
    'months' => [],
    'weekdays' => [],
];
for ($number = 1; $number <= 12; $number++) {
    $labels['months'][] = (string) GetMessage('BELVEB_MEDIA_LIST_MONTH_' . $number);
}
for ($number = 1; $number <= 7; $number++) {
    $labels['weekdays'][] = (string) GetMessage('BELVEB_MEDIA_LIST_WEEKDAY_' . $number);
}

$view = is_array($arResult['VIEW'] ?? null) ? $arResult['VIEW'] : ['status' => 'error'];
$payload = [
    'component' => (string) $arResult['COMPONENT'],
    'signed' => (string) $arResult['SIGNED'],
    'title' => (string) ($arResult['TITLE'] !== '' ? $arResult['TITLE'] : GetMessage('BELVEB_MEDIA_LIST_TITLE')),
    'isFolder' => $arResult['TITLE'] !== '',
    'types' => $arResult['TYPES'],
    'today' => (string) $arResult['TODAY'],
    'fieldError' => (string) $arResult['FIELD_ERROR'],
    'raw' => $arResult['RAW'],
    'labels' => $labels,
    'view' => $view + ['latest' => [], 'items' => [], 'total' => 0, 'page' => 1, 'pages' => 1, 'filtered' => false, 'foundWord' => '', 'filter' => ['q' => '', 'from' => '', 'to' => '', 'type' => '', 'page' => 1]],
];
?>
<section class="mt-6" aria-label="<?= htmlspecialcharsbx($payload['title']) ?>">
    <script>
    BX.message(<?= Json::encode($messages) ?>);
    </script>
    <div id="media-list-root"></div>
    <script type="application/json" id="media-list-data"><?= Json::encode($payload) ?></script>
    <template id="media-list">
        <div>
            <h2 class="text-[25px] font-medium leading-[30px] text-heading">{{ title }}</h2>
            <?php include __DIR__ . '/ui/filters.php'; ?>
            <?php include __DIR__ . '/ui/states.php'; ?>
            <div v-else>
                <template v-if="defaultLayout">
                    <p class="mt-8 text-[20px] font-medium leading-6 text-heading">{{ text('BELVEB_MEDIA_LIST_LATEST') }}</p>
                    <div class="mt-4 grid grid-cols-3 gap-[15px]">
                        <media-card v-for="card in view.latest" :key="'latest-' + card.kind + card.id" :card="card" :button="buttonText"></media-card>
                    </div>
                    <p class="mt-10 text-[20px] font-medium leading-6 text-heading">{{ text('BELVEB_MEDIA_LIST_ALL') }}</p>
                </template>
                <p v-else-if="view.filtered" class="mt-8 text-[18px] leading-[22px] text-foreground">
                    {{ text('BELVEB_MEDIA_LIST_FOUND') }} <b class="font-bold">{{ view.total }}</b> {{ view.foundWord }}
                </p>
                <div class="grid grid-cols-3 gap-[15px]" :class="defaultLayout || view.filtered ? 'mt-4' : 'mt-8'">
                    <media-card v-for="card in view.items" :key="card.kind + card.id" :card="card" :button="buttonText"></media-card>
                </div>
                <ui-pager :page="view.page" :pages="view.pages" :labels="pagerLabels" @change="goPage"></ui-pager>
            </div>
        </div>
    </template>
</section>
