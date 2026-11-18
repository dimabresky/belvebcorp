<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var CBitrixComponent $component */
/** @var array $arResult */

use Bitrix\Main\UI\Extension;
use Bitrix\Main\Web\Json;

$userIcon = SITE_TEMPLATE_PATH . '/images/icon-user.svg';
$errorIcon = $templateFolder . '/images/icon-load-error.svg';
$listUrl = (string) ($arResult['LIST_URL'] ?? '/employers/birthdays/');

Extension::load('ui.vue3');
include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/status-chip.php';
include __DIR__ . '/ui/card.php';
$APPLICATION->IncludeComponent(
    'belveb:birthday.congratulate',
    '',
    [],
    $component,
    ['HIDE_ICONS' => 'Y']
);
$keys = [
    'BELVEB_EMPLOYEES_HOME_TITLE',
    'BELVEB_EMPLOYEES_HOME_NOTE',
    'BELVEB_EMPLOYEES_HOME_CONGRATULATE',
    'BELVEB_EMPLOYEES_HOME_DONE',
    'BELVEB_EMPLOYEES_HOME_ALL',
    'BELVEB_EMPLOYEES_HOME_ERROR_TITLE',
    'BELVEB_EMPLOYEES_HOME_ERROR_TEXT',
    'BELVEB_EMPLOYEES_HOME_RETRY',
    'BELVEB_EMPLOYEES_HOME_EMPTY',
];
$messages = [];
foreach ($keys as $key) {
    $messages[$key] = (string) GetMessage($key);
}
$payload = [
    'component' => (string) ($arResult['COMPONENT'] ?? 'belveb:employees.birthdays.home'),
    'signed' => (string) ($arResult['SIGNED'] ?? ''),
    'listUrl' => $listUrl,
];
?>
<section class="card flex h-full min-h-[382px] min-w-0 flex-col pt-[14px] pr-4 pb-[27px] pl-8" aria-labelledby="employees-title">
    <script>
    BX.message(<?= Json::encode($messages) ?>);
    </script>
    <div id="employees-birthdays-home-root" class="flex min-h-0 flex-1 flex-col"></div>
    <script type="application/json" id="employees-birthdays-home-data"><?= Json::encode($payload) ?></script>
    <template id="employees-birthdays-home">
    <div class="flex min-h-0 flex-1 flex-col">
        <div class="flex items-center gap-[25px]">
            <span class="section-icon rounded-sm"><img src="<?= htmlspecialcharsbx($userIcon) ?>" width="22" height="22" alt=""></span>
            <h2 id="employees-title" class="text-[25px] font-medium leading-[48px] tracking-[-0.8px] text-heading">{{ text('BELVEB_EMPLOYEES_HOME_TITLE') }}</h2>
        </div>
        <p class="mt-[6px] text-[20px] leading-[18px] tracking-[-0.8px] text-heading/70">{{ text('BELVEB_EMPLOYEES_HOME_NOTE') }}</p>
        <?php include __DIR__ . '/ui/states.php'; ?>
        <div v-if="status === 'ready' && mode !== 'empty'" class="mt-auto pt-6">
            <a class="btn h-10 w-[225px] rounded-[10px] border border-accent/60 text-[20px] font-medium text-heading" :href="listHref">{{ text('BELVEB_EMPLOYEES_HOME_ALL') }}</a>
        </div>
        <birthday-congratulate v-if="active" :person="active" @close="active = null" @done="markDone" @blocked="markBlocked"></birthday-congratulate>
    </div>
    </template>
    <script>
    BX.ready(function () {
        var payload = JSON.parse(document.getElementById('employees-birthdays-home-data').textContent);
        var start = function () {
            var bitrixVue = BX.Vue3.BitrixVue;
            var app = bitrixVue.createApp({
                data: function () {
                    return {
                        status: 'loading',
                        mode: '',
                        people: [],
                        active: null,
                        listUrl: payload.listUrl || '',
                    };
                },
                computed: {
                    listHref: function () {
                        var url = this.listUrl;
                        if (this.mode !== 'upcoming') {
                            return url;
                        }
                        return url + (url.indexOf('?') === -1 ? '?' : '&') + 'period=week';
                    },
                },
                mounted: function () {
                    this.reload();
                },
                methods: {
                    text: function (key) {
                        return BX.message(key) || '';
                    },
                    reload: function () {
                        var self = this;
                        this.status = 'loading';
                        this.people = [];
                        this.mode = '';
                        BX.ajax.runComponentAction(payload.component, 'load', {
                            mode: 'class',
                            signedParameters: payload.signed,
                            data: {},
                        }).then(function (response) {
                            var data = response && response.data ? response.data : {};
                            self.mode = data.mode || 'empty';
                            self.people = data.people || [];
                            self.status = 'ready';
                        }, function () {
                            self.status = 'error';
                        });
                    },
                    markDone: function () {
                        if (!this.active) {
                            return;
                        }
                        var id = this.active.id;
                        this.people.forEach(function (person) {
                            if (person.id === id) {
                                person.state = 'done';
                            }
                        });
                    },
                    markBlocked: function () {
                        if (!this.active) {
                            return;
                        }
                        var id = this.active.id;
                        this.people.forEach(function (person) {
                            if (person.id === id) {
                                person.state = '';
                            }
                        });
                    },
                },
                template: '#employees-birthdays-home',
            });
            Object.keys(bitrixVue.components).forEach(function (name) {
                app.component(name, bitrixVue.getMutableComponent(name));
            });
            if (BX.BelvebModal && BX.BelvebModal.install) {
                BX.BelvebModal.install(app);
            }
            app.mount('#employees-birthdays-home-root');
        };
        BX.BelvebModal.ready(start);
    });
    </script>
</section>
