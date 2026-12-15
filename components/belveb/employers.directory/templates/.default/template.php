<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */

use Bitrix\Main\UI\Extension;
use Bitrix\Main\Web\Json;

Extension::load('ui.vue3');
$this->addExternalCss(SITE_TEMPLATE_PATH . '/js/modal/vue-final-modal.css');

include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/avatar-frame.php';

$query = (string) ($arResult['QUERY'] ?? '');
$order = (string) ($arResult['ORDER'] ?? 'asc');
$rows = is_array($arResult['ROWS'] ?? null) ? $arResult['ROWS'] : [];
$sortUrl = (string) ($arResult['SORT_URL'] ?? '/employers/');
$resetUrl = (string) ($arResult['RESET_URL'] ?? '/employers/');
$modalJs = SITE_TEMPLATE_PATH . '/js/modal/vue-final-modal.js';
$absenceIcons = [
    'sick' => belvebTemplateImage('icon-absence-sick.svg'),
    'vacation' => belvebTemplateImage('icon-absence-vacation.svg'),
    'trip' => belvebTemplateImage('icon-absence-trip.svg'),
    'training' => belvebTemplateImage('icon-absence-training.svg'),
];

$openLabel = static function (string $name): string {
    return str_replace('#NAME#', $name, (string) GetMessage('BELVEB_EMPLOYERS_OPEN'));
};
?>
<section class="mt-6" aria-label="<?= GetMessage('BELVEB_EMPLOYERS_SEARCH_LABEL') ?>">
    <form id="employers-search" class="flex flex-wrap items-center gap-10" method="get" action="/employers/">
        <?php if ($order === 'desc') { ?>
            <input type="hidden" name="order" value="desc">
        <?php } ?>
        <label class="relative block w-full max-w-[430px]">
            <span class="sr-only"><?= GetMessage('BELVEB_EMPLOYERS_SEARCH_LABEL') ?></span>
            <input
                class="h-[45px] w-full rounded-[15px] border border-border bg-surface pr-12 pl-[15px] text-[15px] leading-normal tracking-[-0.12px] text-foreground outline-none placeholder:text-muted-soft"
                type="search"
                name="q"
                value="<?= htmlspecialcharsbx($query) ?>"
                placeholder="<?= GetMessage('BELVEB_EMPLOYERS_SEARCH_PLACEHOLDER') ?>"
            >
            <button type="submit" class="absolute top-1/2 right-[15px] -translate-y-1/2" aria-label="<?= GetMessage('BELVEB_EMPLOYERS_SEARCH_LABEL') ?>">
                <img src="<?= belvebTemplateImage('icon-search.svg') ?>" width="15" height="15" alt="">
            </button>
        </label>
        <a class="text-[13px] font-medium leading-[15px] text-primary" href="<?= htmlspecialcharsbx($resetUrl) ?>"><?= GetMessage('BELVEB_EMPLOYERS_RESET') ?></a>
    </form>

    <div id="employers-results">
    <?php if ($rows === []) { ?>
        <p class="mt-6 text-[15px] leading-5 text-muted"><?= GetMessage('BELVEB_EMPLOYERS_EMPTY') ?></p>
    <?php } else { ?>
        <div id="employers-list" class="mt-6">
            <table class="w-full border-collapse text-left">
                <thead>
                    <tr class="text-[13px] font-medium leading-[15px] text-foreground">
                        <th class="pb-3 pr-4 font-medium" scope="col">
                            <a class="inline-flex items-center gap-[10px]" href="<?= htmlspecialcharsbx($sortUrl) ?>" aria-label="<?= GetMessage('BELVEB_EMPLOYERS_SORT') ?>">
                                <?= GetMessage('BELVEB_EMPLOYERS_COL_NAME') ?>
                                <img src="<?= belvebTemplateImage('employers/sort.svg') ?>" width="21" height="16" alt="">
                            </a>
                        </th>
                        <th class="pb-3 pr-4 font-medium" scope="col"><?= GetMessage('BELVEB_EMPLOYERS_COL_PHONE') ?></th>
                        <th class="pb-3 pr-4 font-medium" scope="col"><?= GetMessage('BELVEB_EMPLOYERS_COL_EMAIL') ?></th>
                        <th class="w-[46px] pb-3 font-medium" scope="col"><span class="sr-only"><?= GetMessage('BELVEB_EMPLOYERS_OPEN_COL') ?></span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row) {
                        if (!is_array($row)) {
                            continue;
                        }
                        $name = (string) ($row['name'] ?? '');
                        $position = (string) ($row['position'] ?? '');
                        $department = (string) ($row['department'] ?? '');
                        $avatar = is_array($row['avatar'] ?? null) ? $row['avatar'] : [];
                        $email = (string) ($row['email'] ?? '');
                        $emailHref = (string) ($row['emailHref'] ?? '');
                        $inner = (string) ($row['inner'] ?? '');
                        $phones = is_array($row['phones'] ?? null) ? $row['phones'] : [];
                        ?>
                        <tr class="employers-row border-t border-border hover:bg-tint" data-person="<?= (int) ($row['id'] ?? 0) ?>">
                            <td class="py-3.5 pr-4 pl-[15px] align-middle">
                                <div class="flex items-center gap-[19px]">
                                    <?php belvebAvatar($avatar, 50); ?>
                                    <div class="min-w-0">
                                        <p class="text-[18px] font-medium leading-5 text-foreground"><?= htmlspecialcharsbx($name) ?></p>
                                        <?php if ($position !== '') { ?>
                                            <p class="text-[13px] leading-[15px] text-muted"><?= htmlspecialcharsbx($position) ?></p>
                                        <?php } ?>
                                        <?php if ($department !== '') { ?>
                                            <p class="text-[13px] leading-[15px] text-heading"><?= htmlspecialcharsbx($department) ?></p>
                                        <?php } ?>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 pr-4 align-top">
                                <div class="flex flex-col gap-[5px]">
                                    <?php foreach ($phones as $phone) {
                                        if (!is_array($phone)) {
                                            continue;
                                        }
                                        $phoneText = (string) ($phone['text'] ?? '');
                                        $phoneHref = (string) ($phone['href'] ?? '');
                                        if ($phoneText === '') {
                                            continue;
                                        }
                                        ?>
                                        <div class="flex items-center gap-[5px]">
                                            <img src="<?= belvebTemplateImage('profile/icon-phone.svg') ?>" width="17" height="17" alt="">
                                            <?php if ($phoneHref !== '') { ?>
                                                <a class="whitespace-nowrap text-[15px] leading-5 text-foreground" href="<?= htmlspecialcharsbx($phoneHref) ?>"><?= htmlspecialcharsbx($phoneText) ?></a>
                                            <?php } else { ?>
                                                <span class="whitespace-nowrap text-[15px] leading-5 text-foreground"><?= htmlspecialcharsbx($phoneText) ?></span>
                                            <?php } ?>
                                        </div>
                                    <?php } ?>
                                    <?php if ($inner !== '') { ?>
                                        <div class="flex items-center gap-[5px]">
                                            <img src="<?= belvebTemplateImage('profile/icon-phone.svg') ?>" width="17" height="17" alt="">
                                            <span class="whitespace-nowrap text-[15px] leading-5 text-foreground"><?= GetMessage('BELVEB_EMPLOYERS_INNER') ?> <?= htmlspecialcharsbx($inner) ?></span>
                                        </div>
                                    <?php } ?>
                                </div>
                            </td>
                            <td class="py-3.5 pr-4 align-top">
                                <?php if ($email !== '') { ?>
                                    <div class="flex items-center gap-[5px]">
                                        <img src="<?= belvebTemplateImage('profile/icon-mail.svg') ?>" width="17" height="17" alt="">
                                        <?php if ($emailHref !== '') { ?>
                                            <a class="whitespace-nowrap text-[15px] leading-5 text-foreground" href="<?= htmlspecialcharsbx($emailHref) ?>"><?= htmlspecialcharsbx($email) ?></a>
                                        <?php } else { ?>
                                            <span class="whitespace-nowrap text-[15px] leading-5 text-foreground"><?= htmlspecialcharsbx($email) ?></span>
                                        <?php } ?>
                                    </div>
                                <?php } ?>
                            </td>
                            <td class="employers-open align-middle">
                                <button
                                    type="button"
                                    class="flex size-[30px] cursor-pointer items-center justify-center rounded-full border border-muted"
                                    data-person="<?= (int) ($row['id'] ?? 0) ?>"
                                    aria-label="<?= htmlspecialcharsbx($openLabel($name)) ?>"
                                >
                                    <img src="<?= belvebTemplateImage('icon-chevron-right.svg') ?>" width="13" height="13" alt="">
                                </button>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    <?php } ?>
    </div>
</section>
<script type="application/json" id="employers-data"><?= Json::encode($rows) ?></script>

<template id="employers-drawer-root">
<vue-final-modal
    :model-value="open"
    :teleport-to="false"
    class="flex justify-end"
    content-class="h-full w-full max-w-[473px] overflow-y-auto bg-white"
    overlay-class="!bg-[rgba(51,55,64,0.25)]"
    content-transition="vfm-slide-right"
    overlay-transition="vfm-fade"
    :focus-trap="trap"
    :z-index-fn="zIndex"
    @update:model-value="onModel"
>
    <div v-if="person" class="relative px-8 pt-8 pb-10">
        <button id="employers-drawer-close" type="button" class="employers-drawer-close absolute top-8 right-8 flex size-[50px] items-center justify-center rounded-full bg-tint" @click="close" aria-label="<?= GetMessage('BELVEB_EMPLOYERS_CLOSE') ?>">
            <img src="<?= belvebTemplateImage('booking/icon-close.svg') ?>" width="16" height="16" alt="">
        </button>
        <div class="employers-drawer-head">
            <belveb-avatar-frame class="employers-drawer-head__avatar" :view="person.avatar" :size="115" kind="auto"></belveb-avatar-frame>
            <div class="employers-drawer-head__info min-w-0">
                <p class="text-[25px] font-bold leading-7 text-foreground">{{ person.name }}</p>
                <p v-if="person.position" class="mt-2.5 text-[20px] leading-[18px] text-muted">{{ person.position }}</p>
                <div v-if="person.department || person.absence" class="employers-drawer-badges">
                    <p v-if="person.department" class="employers-drawer-department">{{ person.department }}</p>
                    <p v-if="person.absence" class="employers-drawer-absence">
                        <img v-if="absenceBadgeIcon(person.absence)" class="employers-drawer-absence__icon" :src="absenceBadgeIcon(person.absence).src" :width="absenceBadgeIcon(person.absence).width" :height="absenceBadgeIcon(person.absence).height" alt="" aria-hidden="true">
                        <span>{{ person.absence.label }}</span>
                    </p>
                </div>
            </div>
            <a
                v-if="person.profileUrl"
                id="employers-drawer-profile"
                class="btn btn-primary employers-drawer-profile employers-drawer-head__profile inline-flex h-auto rounded-[8px] px-4 py-2 text-[14px] leading-5 tracking-normal"
                :href="person.profileUrl"
            ><?= GetMessage('BELVEB_EMPLOYERS_VIEW_PROFILE') ?></a>
        </div>
        <div class="employers-drawer-tabs mt-8" role="tablist">
            <button type="button" role="tab" class="employers-drawer-tab" :class="{'is-current': tab === 'contacts'}" :aria-selected="tab === 'contacts'" @click="setTab('contacts')">
                <span class="employers-drawer-tab__icon" style="width:16px;height:16px;-webkit-mask-image:url('<?= belvebTemplateImage('employers/phone.svg') ?>');mask-image:url('<?= belvebTemplateImage('employers/phone.svg') ?>')"></span>
                <?= GetMessage('BELVEB_EMPLOYERS_TAB_CONTACTS') ?>
            </button>
            <button type="button" role="tab" class="employers-drawer-tab" :class="{'is-current': tab === 'about'}" :aria-selected="tab === 'about'" @click="setTab('about')">
                <span class="employers-drawer-tab__icon" style="width:13px;height:14px;-webkit-mask-image:url('<?= belvebTemplateImage('employers/person.svg') ?>');mask-image:url('<?= belvebTemplateImage('employers/person.svg') ?>')"></span>
                <?= GetMessage('BELVEB_EMPLOYERS_TAB_ABOUT') ?>
            </button>
        </div>
        <div v-if="tab === 'contacts'" class="employers-drawer-panel mt-6 flex flex-col gap-4" role="tabpanel">
            <div v-if="person.email">
                <p class="flex items-center gap-[6px] text-[15px] font-medium leading-[18px] text-primary">
                    <img src="<?= belvebTemplateImage('profile/icon-mail.svg') ?>" width="17" height="17" alt="">
                    <?= GetMessage('BELVEB_EMPLOYERS_MAIL') ?>
                </p>
                <a v-if="person.emailHref" class="pt-1 text-[15px] leading-[15px] text-foreground" :href="person.emailHref">{{ person.email }}</a>
                <p v-else class="pt-1 text-[15px] leading-[15px] text-foreground">{{ person.email }}</p>
            </div>
            <div v-if="person.phones && person.phones.length">
                <p class="flex items-center gap-[6px] text-[15px] font-medium leading-[18px] text-primary">
                    <img src="<?= belvebTemplateImage('profile/icon-phone.svg') ?>" width="17" height="17" alt="">
                    <?= GetMessage('BELVEB_EMPLOYERS_PHONE') ?>
                </p>
                <div class="flex flex-col gap-1 pt-1">
                    <template v-for="(phone, index) in person.phones" :key="index">
                        <a v-if="phone.href" class="text-[15px] leading-[15px] text-foreground" :href="phone.href">{{ phone.text }}</a>
                        <p v-else class="text-[15px] leading-[15px] text-foreground">{{ phone.text }}</p>
                    </template>
                </div>
            </div>
            <div v-if="person.inner">
                <p class="flex items-center gap-[6px] text-[15px] font-medium leading-[18px] text-primary">
                    <img src="<?= belvebTemplateImage('profile/icon-phone.svg') ?>" width="17" height="17" alt="">
                    <?= GetMessage('BELVEB_EMPLOYERS_EXTENSION') ?>
                </p>
                <p class="pt-1 text-[15px] leading-[15px] text-foreground">{{ person.inner }}</p>
            </div>
            <div v-if="person.address">
                <p class="flex items-center gap-[6px] text-[15px] font-medium leading-[18px] text-primary">
                    <img src="<?= belvebTemplateImage('profile/icon-office.svg') ?>" width="17" height="17" alt="">
                    <?= GetMessage('BELVEB_EMPLOYERS_ADDRESS') ?>
                </p>
                <p class="pt-1 text-[15px] leading-[15px] text-foreground">{{ person.address }}</p>
            </div>
        </div>
        <div v-else class="employers-drawer-panel mt-6 flex flex-col gap-4" role="tabpanel">
            <div v-if="person.department">
                <p class="flex items-center gap-[6px] text-[15px] font-medium leading-[18px] text-primary">
                    <img src="<?= belvebTemplateImage('profile/icon-org.svg') ?>" width="17" height="17" alt="">
                    <?= GetMessage('BELVEB_EMPLOYERS_DEPARTMENT') ?>
                </p>
                <p class="pt-1 text-[15px] leading-[15px] text-foreground">{{ person.department }}</p>
            </div>
            <div v-if="person.position">
                <p class="flex items-center gap-[6px] text-[15px] font-medium leading-[18px] text-primary">
                    <img src="<?= belvebTemplateImage('profile/icon-briefcase.svg') ?>" width="17" height="17" alt="">
                    <?= GetMessage('BELVEB_EMPLOYERS_POSITION') ?>
                </p>
                <p class="pt-1 text-[15px] leading-[15px] text-foreground">{{ person.position }}</p>
            </div>
            <div v-if="person.birthday">
                <p class="flex items-center gap-[6px] text-[15px] font-medium leading-[18px] text-primary">
                    <img src="<?= belvebTemplateImage('icon-birthday.svg') ?>" width="15.75" height="17.3333" alt="">
                    <?= GetMessage('BELVEB_EMPLOYERS_BIRTHDAY') ?>
                </p>
                <p class="pt-1 text-[15px] leading-[15px] text-foreground">{{ person.birthday }}</p>
            </div>
            <div data-duties>
                <p class="text-[15px] font-medium leading-5 text-[#1f2937]"><?= GetMessage('BELVEB_EMPLOYERS_DUTIES') ?></p>
                <div v-if="person.instructionName" data-duties-state="filled" class="mt-[9px] rounded-[12px] bg-[#f9fafb] p-3 text-[15px] leading-[18px] text-[#4b5563]">
                    <p>{{ person.instructionName }}</p>
                    <p v-if="person.instructionVersion" class="mt-2.5"><?= GetMessage('BELVEB_EMPLOYERS_DUTIES_VERSION') ?> {{ person.instructionVersion }}</p>
                    <p v-if="person.instructionPreview" class="mt-2.5 whitespace-pre-line">{{ person.instructionPreview }}</p>
                </div>
                <p v-else data-duties-state="empty" class="mt-[9px] rounded-[12px] bg-[#f9fafb] p-3 text-[15px] leading-[18px] text-[#4b5563]"><?= GetMessage('BELVEB_EMPLOYERS_DUTIES_EMPTY') ?></p>
            </div>
        </div>
    </div>
</vue-final-modal>
</template>
<div id="employers-drawer"></div>
<script>
BX.ready(function () {
    var dataNode = document.getElementById('employers-data');
    var people = dataNode ? JSON.parse(dataNode.textContent) : [];
    var results = document.getElementById('employers-results');
    var form = document.getElementById('employers-search');
    var input = form ? form.querySelector('[name="q"]') : null;
    var modalJs = <?= Json::encode($modalJs) ?>;
    var absenceIcons = <?= Json::encode($absenceIcons) ?>;
    var vm = null;
    var shown = input ? input.value.trim() : '';
    if (shown.length < 3) {
        shown = '';
    }
    var flight = 0;
    var timer = 0;
    // shortcut: each keystroke fetches the whole page, switch to a fragment when this gets heavy
    var load = function (query) {
        var seq = ++flight;
        var params = new URLSearchParams();
        if (query) {
            params.set('q', query);
        }
        var order = form ? form.querySelector('[name="order"]') : null;
        if (order && order.value === 'desc') {
            params.set('order', 'desc');
        }
        var url = '/employers/' + (params.toString() ? '?' + params.toString() : '');
        fetch(url, {credentials: 'same-origin'}).then(function (response) {
            return response.text();
        }).then(function (html) {
            if (seq !== flight) {
                return;
            }
            var doc = new DOMParser().parseFromString(html, 'text/html');
            var next = doc.getElementById('employers-results');
            var data = doc.getElementById('employers-data');
            if (!next || !data || !results) {
                return;
            }
            results.innerHTML = next.innerHTML;
            people = JSON.parse(data.textContent);
            if (vm) {
                vm.people = people;
            }
            shown = query;
            history.replaceState(null, '', url);
        }).catch(function () {});
    };
    if (form && input) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            window.clearTimeout(timer);
            var query = input.value.trim();
            load(query.length < 3 ? '' : query);
        });
        input.addEventListener('input', function () {
            window.clearTimeout(timer);
            timer = window.setTimeout(function () {
                var query = input.value.trim();
                if (query.length < 3) {
                    query = '';
                }
                if (query === shown) {
                    return;
                }
                load(query);
            }, 300);
        });
    }
    if (results) {
        results.addEventListener('click', function (event) {
            if (event.target.closest('a')) {
                return;
            }
            var button = event.target.closest('[data-person]');
            if (!button || !vm) {
                return;
            }
            vm.show(button.getAttribute('data-person'));
        });
    }
    var start = function () {
        var bitrixVue = BX.Vue3.BitrixVue;
        var app = bitrixVue.createApp({
            data: function () {
                return {
                    people: people,
                    person: null,
                    open: false,
                    tab: 'contacts',
                };
            },
            computed: {
                trap: function () {
                    return {initialFocus: '#employers-drawer-close'};
                },
            },
            methods: {
                show: function (id) {
                    var key = String(id);
                    var found = null;
                    this.people.forEach(function (row) {
                        if (String(row.id) === key) {
                            found = row;
                        }
                    });
                    if (!found) {
                        return;
                    }
                    this.person = found;
                    this.tab = 'contacts';
                    this.open = true;
                },
                close: function () {
                    this.open = false;
                },
                onModel: function (value) {
                    this.open = !!value;
                },
                setTab: function (tab) {
                    this.tab = tab;
                },
                absenceBadgeIcon: function (absence) {
                    var key = absence && absence.icon;
                    if (!key || !absenceIcons[key]) {
                        return null;
                    }
                    var sizes = {
                        vacation: {width: 17, height: 17},
                        sick: {width: 16, height: 15},
                        trip: {width: 16, height: 16},
                        training: {width: 16, height: 16},
                    };
                    var size = sizes[key] || {width: 16, height: 16};

                    return {src: absenceIcons[key], width: size.width, height: size.height};
                },
                zIndex: function () {
                    return 40;
                },
            },
            template: '#employers-drawer-root',
        });
        Object.keys(bitrixVue.components).forEach(function (name) {
            app.component(name, bitrixVue.getMutableComponent(name));
        });
        if (!BX.BelvebModal) {
            return;
        }
        BX.BelvebModal.install(app);
        vm = app.mount('#employers-drawer');
    };
    if (BX.BelvebModal) {
        start();
        return;
    }
    BX.load([modalJs], start, document, start);
});
</script>
