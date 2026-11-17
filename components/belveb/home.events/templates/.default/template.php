<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */

use Bitrix\Main\UI\Extension;
use Bitrix\Main\Web\Json;

Extension::load('ui.vue3');

$errorIcon = $templateFolder . '/images/icon-load-error.svg';
$view = is_array($arResult['VIEW'] ?? null) ? $arResult['VIEW'] : ['status' => 'error', 'rows' => []];
$keys = [
    'BELVEB_HOME_EVENTS_TAB_EVENTS',
    'BELVEB_HOME_EVENTS_ERROR_TITLE',
    'BELVEB_HOME_EVENTS_ERROR_TEXT',
    'BELVEB_HOME_EVENTS_RETRY',
];
$messages = [];
foreach ($keys as $key) {
    $messages[$key] = (string) GetMessage($key);
}
$payload = [
    'component' => (string) ($arResult['COMPONENT'] ?? 'belveb:home.events'),
    'signed' => (string) ($arResult['SIGNED'] ?? ''),
    'status' => (string) ($view['status'] ?? 'error'),
    'rows' => is_array($view['rows'] ?? null) ? $view['rows'] : [],
];
?>
<section class="card flex h-full min-h-[382px] w-full min-w-0 flex-col pt-[26px] pr-[13px] pb-[21px] pl-[17px]" aria-labelledby="events-title">
    <script>
    BX.message(<?= Json::encode($messages) ?>);
    </script>
    <div id="home-events-root" class="flex min-h-0 flex-1 flex-col"></div>
    <script type="application/json" id="home-events-data"><?= Json::encode($payload) ?></script>
    <template id="home-events">
        <div class="flex min-h-0 flex-1 flex-col">
            <?php include __DIR__ . '/ui/tabs.php'; ?>
            <div v-if="status === 'error'" class="flex flex-1 flex-col items-center justify-center px-4 py-8 text-center">
                <span class="flex size-[60px] items-center justify-center rounded-[10px] bg-[#ffd9dd]">
                    <img src="<?= htmlspecialcharsbx($errorIcon) ?>" width="30" height="30" alt="">
                </span>
                <p class="mt-6 text-[25px] font-medium leading-[22px] text-heading">{{ text('BELVEB_HOME_EVENTS_ERROR_TITLE') }}</p>
                <p class="mt-2.5 text-[20px] leading-[22px] text-muted">{{ text('BELVEB_HOME_EVENTS_ERROR_TEXT') }}</p>
                <button type="button" class="btn btn-primary mt-6 h-[35px] rounded-[10px] px-6 text-[18px]" @click="reload">{{ text('BELVEB_HOME_EVENTS_RETRY') }}</button>
            </div>
            <?php include __DIR__ . '/ui/summary.php'; ?>
        </div>
    </template>
    <script>
    BX.ready(function () {
        var payload = JSON.parse(document.getElementById('home-events-data').textContent);
        var bitrixVue = BX.Vue3.BitrixVue;
        var app = bitrixVue.createApp({
            data: function () {
                return {
                    tab: 'events',
                    status: payload.status || 'error',
                    rows: payload.rows || [],
                };
            },
            methods: {
                text: function (key) {
                    return BX.message(key) || '';
                },
                reload: function () {
                    var self = this;
                    this.status = 'loading';
                    BX.ajax.runComponentAction(payload.component, 'summary', {
                        mode: 'class',
                        signedParameters: payload.signed,
                        data: {},
                    }).then(function (response) {
                        var data = response && response.data ? response.data : {};
                        self.rows = data.rows || [];
                        self.status = data.status || 'ready';
                    }, function () {
                        self.status = 'error';
                    });
                },
            },
            template: '#home-events',
        });
        Object.keys(bitrixVue.components).forEach(function (name) {
            app.component(name, bitrixVue.getMutableComponent(name));
        });
        app.mount('#home-events-root');
    });
    </script>
</section>
