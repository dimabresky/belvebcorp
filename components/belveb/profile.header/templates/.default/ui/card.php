<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$field = 'mt-1 h-[42px] w-full rounded-[12px] border border-border bg-white px-3 text-body text-foreground outline-none focus:border-primary';
$lock = 'mt-1 flex min-h-11 w-full items-center justify-between gap-2 rounded-[12px] border border-border bg-canvas px-3 py-2 text-left text-[15px] font-medium leading-[15px] text-foreground';
?>
<template id="profile-header-card">
<div class="flex flex-col gap-6" :class="editing ? 'pb-28' : ''">
    <p v-if="editing" class="flex gap-3 rounded-[16px] border border-border bg-tint px-4 py-3 text-body text-foreground" role="status">
        <span class="min-w-0">
            <b class="font-medium">{{ msg('BELVEB_PROFILE_EDIT_NOTE_TITLE') }}</b>
            {{ msg('BELVEB_PROFILE_EDIT_NOTE') }}
            <button type="button" class="font-medium text-primary underline" @click="openHr('')">{{ msg('BELVEB_PROFILE_EDIT_NOTE_LINK') }}</button>.
        </span>
    </p>

    <section class="overflow-hidden rounded-[16px] border border-[#e7e7f0] bg-white" aria-labelledby="profile-name">
        <div class="relative min-h-[170px] bg-[#333740] text-white">
            <img v-if="shownCover === 'art'" class="profile-cover absolute inset-0 h-full w-full max-w-none object-cover" :src="assets.cover" alt="">
            <img v-else-if="shownCover === 'file'" class="profile-cover absolute inset-0 h-full w-full max-w-none object-cover" :src="shownCoverUrl" alt="">
            <div v-else-if="shownCover === 'blue'" class="absolute inset-0 bg-[linear-gradient(120deg,var(--color-header),var(--color-accent))]"></div>
            <div v-else-if="shownCover === 'teal'" class="absolute inset-0 bg-[linear-gradient(120deg,var(--color-header),var(--color-success))]"></div>
            <div v-else class="absolute inset-0 bg-[linear-gradient(120deg,var(--color-heading),var(--color-muted))]"></div>
            <p v-if="!editing && !saved.pv.cover" class="absolute bottom-3 left-4 z-[1] text-[15px] leading-[18px] text-white/80">{{ msg('BELVEB_PROFILE_COVER_HIDDEN') }}</p>
            <button v-if="canEdit && !editing" type="button" class="icon-button absolute top-[11px] right-[11px] z-[1] bg-white/20 backdrop-blur" :aria-label="msg('BELVEB_PROFILE_EDIT')" @click="enter">
                <img :src="assets.edit" width="24" height="24" alt="">
            </button>
            <div v-if="editing" class="absolute top-[11px] right-[11px] z-[1] flex flex-wrap justify-end gap-2">
                <span class="inline-flex h-10 items-center gap-2 rounded-[24px] border border-white/40 bg-black/30 px-3 text-[15px] font-medium text-white">
                    <span class="badge-online"></span>
                    {{ msg('BELVEB_PROFILE_MODE') }}
                </span>
                <button type="button" class="btn h-10 gap-[6px] rounded-[24px] bg-white px-4 text-[15px] font-medium leading-[15px] text-heading" @click="openCover">
                    {{ msg('BELVEB_PROFILE_COVER') }}
                </button>
            </div>
            <div class="relative z-[1] flex flex-col gap-4 py-4 pl-4 pr-16 sm:flex-row sm:items-center sm:gap-8 sm:py-[18px] sm:pl-8" :class="editing ? 'pt-16 sm:pt-[18px]' : ''">
                <div class="relative w-fit shrink-0">
                    <img v-if="avatarSrc" class="size-[110px] rounded-full border-2 border-white object-cover xl:size-[130px]" :src="avatarSrc" width="130" height="130" :alt="saved.name">
                    <span v-else class="inline-flex size-[110px] rounded-full border-2 border-white bg-white/15 xl:size-[130px]" aria-hidden="true"></span>
                    <button v-if="editing" type="button" class="icon-button absolute right-0 bottom-0 size-10 bg-white" :aria-label="msg('BELVEB_PROFILE_EDIT_PHOTO')" @click="openPhoto">
                        <img :src="assets.editDark" width="16" height="16" alt="">
                    </button>
                </div>
                <div class="flex min-w-0 flex-1 flex-col gap-[5px]">
                    <div class="flex min-w-0 flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <h1 id="profile-name" class="text-[24px] font-medium leading-[28px] text-white xl:text-[30px]">
                                <button v-if="editing" type="button" class="inline-flex items-center gap-2 text-left" @click="openLock($event, 'BELVEB_PROFILE_LOCK_NAME', 'fio')">
                                    <span>{{ saved.name }}</span>
                                    <span class="inline-flex text-white" v-html="lockSvg"></span>
                                </button>
                                <template v-else>{{ saved.name }}</template>
                            </h1>
                            <p v-if="saved.position" class="mt-[5px] text-[18px] leading-[18px] text-white xl:text-[20px]">
                                <button v-if="editing" type="button" class="inline-flex items-center gap-2 text-left" @click="openLock($event, 'BELVEB_PROFILE_LOCK_POSITION', 'position')">
                                    <span>{{ saved.position }}</span>
                                    <span class="inline-flex text-white" v-html="lockSvg"></span>
                                </button>
                                <template v-else>{{ saved.position }}</template>
                            </p>
                        </div>
                        <div v-if="!editing" class="flex w-full shrink-0 flex-col gap-[10px] sm:w-[227px]">
                            <button v-if="canEdit" type="button" class="btn h-10 gap-[6px] rounded-[24px] bg-white px-4 text-[15px] font-medium leading-[15px] text-heading" @click="enter">
                                <img :src="assets.editDark" width="13" height="13" alt="">
                                {{ msg('BELVEB_PROFILE_EDIT') }}
                            </button>
                            <a class="btn h-10 rounded-[24px] border border-white bg-transparent px-4 text-[15px] font-medium leading-[15px] text-white" href="#">{{ msg('BELVEB_PROFILE_PAYSLIP') }}</a>
                        </div>
                    </div>
                    <p v-if="saved.tabel" class="text-[15px] leading-[18px] text-white/80">
                        <button v-if="editing" type="button" class="inline-flex items-center gap-2 text-left" @click="openLock($event, 'BELVEB_PROFILE_LOCK_TABEL', '')">
                            <span>{{ msg('BELVEB_PROFILE_NUMBER') }} {{ saved.tabel }}</span>
                            <span class="inline-flex text-white" v-html="lockSvg"></span>
                        </button>
                        <template v-else>{{ msg('BELVEB_PROFILE_NUMBER') }} {{ saved.tabel }}</template>
                    </p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 px-4 py-6 min-[30rem]:grid-cols-2 xl:grid-cols-3 xl:gap-[50px] xl:px-8 xl:py-[34px]">
            <div class="flex flex-col gap-3">
                <h2 class="flex items-center gap-[15px] text-[20px] font-bold leading-7 text-heading">
                    <span class="inline-flex size-[35px] items-center justify-center rounded-full bg-tint">
                        <img :src="assets.contacts" width="17" height="17" alt="">
                    </span>
                    {{ msg('BELVEB_PROFILE_CONTACTS') }}
                </h2>
                <div v-if="!editing" class="flex flex-col gap-[15px]">
                    <div v-if="saved.email" class="flex flex-col">
                        <p class="flex items-center gap-[6px] text-[15px] font-medium leading-[18px] text-primary"><img :src="assets.mail" width="17" height="17" alt="">{{ msg('BELVEB_PROFILE_MAIL') }}</p>
                        <a class="pt-1 text-[15px] font-medium leading-[15px] text-foreground" :href="'mailto:' + saved.email">{{ saved.email }}</a>
                    </div>
                    <div v-if="saved.phone" class="flex flex-col">
                        <p class="flex items-center gap-[6px] text-[15px] font-medium leading-[18px] text-primary"><img :src="assets.phone" width="17" height="17" alt="">{{ msg('BELVEB_PROFILE_PHONE') }}</p>
                        <template v-if="saved.pv.phone">
                            <a v-if="saved.phoneHref" class="pt-1 text-[15px] font-medium leading-[15px] text-foreground" :href="saved.phoneHref">{{ saved.phone }}</a>
                            <p v-else class="pt-1 text-[15px] font-medium leading-[15px] text-foreground">{{ saved.phone }}</p>
                        </template>
                        <p v-else class="pt-1 text-caption">{{ msg('BELVEB_PROFILE_HIDDEN') }}</p>
                    </div>
                    <div v-if="saved.inner" class="flex flex-col">
                        <p class="flex items-center gap-[6px] text-[15px] font-medium leading-[18px] text-primary"><img :src="assets.phone" width="17" height="17" alt="">{{ msg('BELVEB_PROFILE_EXTENSION') }}</p>
                        <p class="pt-1 text-[15px] font-medium leading-[15px] text-foreground">{{ saved.inner }}</p>
                    </div>
                </div>
                <div v-else class="flex flex-col gap-[15px]">
                    <div>
                        <p class="flex items-center gap-[6px] text-[15px] font-medium leading-[18px] text-primary"><img :src="assets.mail" width="17" height="17" alt="">{{ msg('BELVEB_PROFILE_MAIL') }}</p>
                        <button type="button" class="<?= $lock ?>" @click="openLock($event, 'BELVEB_PROFILE_LOCK_MAIL', '')"><span class="min-w-0 break-words">{{ saved.email }}</span><span class="inline-flex shrink-0 text-muted" v-html="lockSvg"></span></button>
                    </div>
                    <div>
                        <label class="flex items-center gap-[6px] text-[15px] font-medium leading-[18px] text-primary" for="profile-phone"><img :src="assets.phone" width="17" height="17" alt="">{{ msg('BELVEB_PROFILE_PHONE') }}</label>
                        <input id="profile-phone" class="<?= $field ?>" :class="phoneError ? '!border-[var(--color-toast-error)]' : ''" type="tel" inputmode="tel" autocomplete="tel" :value="draft.phone" :aria-invalid="phoneError ? 'true' : 'false'" @input="onPhone">
                        <p class="mt-1 text-caption">{{ draft.pv.phone ? msg('BELVEB_PROFILE_PHONE_HINT_ON') : msg('BELVEB_PROFILE_PHONE_HINT_OFF') }}</p>
                        <p v-if="phoneError" class="mt-1 text-[12px] leading-4 text-[var(--color-toast-error)]" role="alert">{{ msg('BELVEB_PROFILE_PHONE_INVALID') }}</p>
                    </div>
                    <div>
                        <p class="flex items-center gap-[6px] text-[15px] font-medium leading-[18px] text-primary"><img :src="assets.phone" width="17" height="17" alt="">{{ msg('BELVEB_PROFILE_EXTENSION') }}</p>
                        <button type="button" class="<?= $lock ?>" @click="openLock($event, 'BELVEB_PROFILE_LOCK_INNER', '')"><span>{{ saved.inner }}</span><span class="inline-flex shrink-0 text-muted" v-html="lockSvg"></span></button>
                    </div>
                </div>
            </div>

            <div class="flex flex-col gap-3 min-[30rem]:border-l min-[30rem]:border-[#e7e7f0] min-[30rem]:pl-[25px]">
                <h2 class="flex items-center gap-[15px] text-[20px] font-bold leading-7 text-heading">
                    <span class="inline-flex size-[35px] items-center justify-center rounded-full bg-tint">
                        <img :src="assets.pin" width="17" height="17" alt="">
                    </span>
                    {{ msg('BELVEB_PROFILE_WORKPLACE') }}
                </h2>
                <div class="flex flex-col gap-[15px]">
                    <div v-if="saved.department || editing">
                        <p class="flex items-center gap-[6px] text-[15px] font-medium leading-[18px] text-primary"><img :src="assets.org" width="17" height="17" alt="">{{ msg('BELVEB_PROFILE_DEPARTMENT') }}</p>
                        <button v-if="editing" type="button" class="<?= $lock ?>" @click="openLock($event, 'BELVEB_PROFILE_LOCK_DEPARTMENT', 'department')"><span>{{ saved.department }}</span><span class="inline-flex shrink-0 text-muted" v-html="lockSvg"></span></button>
                        <p v-else class="pt-1 text-[15px] font-medium leading-[15px] text-foreground">{{ saved.department }}</p>
                    </div>
                    <div v-if="saved.position || editing">
                        <p class="flex items-center gap-[6px] text-[15px] font-medium leading-[18px] text-primary"><img :src="assets.briefcase" width="17" height="17" alt="">{{ msg('BELVEB_PROFILE_POSITION') }}</p>
                        <button v-if="editing" type="button" class="<?= $lock ?>" @click="openLock($event, 'BELVEB_PROFILE_LOCK_POSITION', 'position')"><span>{{ saved.position }}</span><span class="inline-flex shrink-0 text-muted" v-html="lockSvg"></span></button>
                        <p v-else class="pt-1 text-[15px] font-medium leading-[15px] text-foreground">{{ saved.position }}</p>
                    </div>
                    <div v-if="saved.address || editing">
                        <p class="flex items-center gap-[6px] text-[15px] font-medium leading-[18px] text-primary"><img :src="assets.office" width="17" height="17" alt="">{{ msg('BELVEB_PROFILE_OFFICE') }}</p>
                        <button v-if="editing" type="button" class="<?= $lock ?>" @click="openLock($event, 'BELVEB_PROFILE_LOCK_OFFICE', 'office')"><span>{{ saved.address }}</span><span class="inline-flex shrink-0 text-muted" v-html="lockSvg"></span></button>
                        <p v-else class="pt-1 text-[15px] font-medium leading-[15px] text-foreground">{{ saved.address }}</p>
                    </div>
                </div>
            </div>

            <div v-if="saved.manager" class="flex flex-col gap-[15px] min-[30rem]:border-l min-[30rem]:border-[#e7e7f0] min-[30rem]:pl-[25px]">
                <h2 class="flex items-center gap-[15px] text-[20px] font-bold leading-7 text-heading">
                    <span class="inline-flex size-[35px] items-center justify-center rounded-full bg-tint">
                        <img :src="assets.person" width="15" height="17" alt="">
                    </span>
                    {{ msg('BELVEB_PROFILE_MANAGER') }}
                </h2>
                <div class="relative flex items-start gap-5" :class="editing ? 'rounded-[12px] border border-border bg-canvas p-3' : ''">
                    <img v-if="saved.manager.photo" class="size-[60px] shrink-0 rounded-full object-cover" :src="saved.manager.photo" width="60" height="60" :alt="saved.manager.name">
                    <span v-else class="inline-flex size-[60px] shrink-0 rounded-full bg-[#e7e7f0]" aria-hidden="true"></span>
                    <div class="min-w-0">
                        <p v-if="saved.manager.name" class="text-[18px] font-bold leading-[22px] text-foreground">{{ saved.manager.name }}</p>
                        <p v-if="saved.manager.position" class="mt-[5px] text-[13px] leading-[15px] text-muted">{{ saved.manager.position }}</p>
                        <div class="mt-[9px] flex flex-col gap-[5px]">
                            <div v-if="saved.manager.email">
                                <p class="flex items-center gap-[6px] text-[13px] font-medium leading-[18px] text-primary"><img :src="assets.mail" width="17" height="17" alt="">{{ msg('BELVEB_PROFILE_MAIL') }}</p>
                                <a class="pt-1 text-[15px] font-medium leading-[15px] text-foreground" :href="'mailto:' + saved.manager.email">{{ saved.manager.email }}</a>
                            </div>
                            <div v-if="saved.manager.phone">
                                <p class="flex items-center gap-[6px] text-[13px] font-medium leading-[18px] text-primary"><img :src="assets.phone" width="17" height="17" alt="">{{ msg('BELVEB_PROFILE_PHONE') }}</p>
                                <a v-if="saved.manager.phoneHref" class="pt-1 text-[15px] font-medium leading-[15px] text-foreground" :href="saved.manager.phoneHref">{{ saved.manager.phone }}</a>
                                <p v-else class="pt-1 text-[15px] font-medium leading-[15px] text-foreground">{{ saved.manager.phone }}</p>
                            </div>
                        </div>
                    </div>
                    <button v-if="editing" type="button" class="absolute top-3 right-3 inline-flex text-muted" :aria-label="msg('BELVEB_PROFILE_LOCK_READ')" @click="openLock($event, 'BELVEB_PROFILE_LOCK_MANAGER', 'manager')"><span v-html="lockSvg"></span></button>
                </div>
            </div>
        </div>

    </section>

    <section v-if="editing" class="rounded-[16px] border border-[#e7e7f0] bg-white px-4 py-6 xl:px-8" aria-labelledby="profile-absences">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h2 id="profile-absences" class="text-[20px] font-bold leading-7 text-heading">{{ msg('BELVEB_PROFILE_ABS_TITLE') }}</h2>
                <p class="mt-1 text-body text-muted">{{ msg('BELVEB_PROFILE_ABS_LEAD') }}</p>
            </div>
            <button type="button" class="btn btn-primary-sm" @click="openAbsence">{{ msg('BELVEB_PROFILE_ABS_ADD') }}</button>
        </div>
        <form v-if="absOpen" class="mt-4 grid gap-3" @submit.prevent="storeAbsence">
            <h3 class="text-[18px] font-medium leading-[22px] text-heading">{{ msg('BELVEB_PROFILE_ABS_NEW') }}</h3>
            <div>
                <p class="text-[15px] font-medium leading-[18px] text-primary">{{ msg('BELVEB_PROFILE_ABS_TYPE') }}</p>
                <div class="mt-2 flex flex-wrap gap-2">
                    <span class="btn btn-primary-sm">{{ msg('BELVEB_PROFILE_ABS_SICK') }}</span>
                    <button type="button" class="btn btn-ghost gap-2" @click="openLock($event, 'BELVEB_PROFILE_LOCK_VACATION', '')">{{ msg('BELVEB_PROFILE_ABS_VACATION') }}<span class="inline-flex" v-html="lockSvg"></span></button>
                    <button type="button" class="btn btn-ghost gap-2" @click="openLock($event, 'BELVEB_PROFILE_LOCK_TRIP', '')">{{ msg('BELVEB_PROFILE_ABS_TRIP') }}<span class="inline-flex" v-html="lockSvg"></span></button>
                </div>
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <label class="text-[15px] font-medium leading-[18px] text-primary" for="profile-abs-start">{{ msg('BELVEB_PROFILE_ABS_START') }}
                    <input id="profile-abs-start" class="<?= $field ?>" type="date" v-model="absForm.start">
                </label>
                <label class="text-[15px] font-medium leading-[18px] text-primary" for="profile-abs-end">{{ msg('BELVEB_PROFILE_ABS_END') }}
                    <input id="profile-abs-end" class="<?= $field ?>" type="date" v-model="absForm.end" :disabled="absForm.open">
                </label>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-body text-muted">{{ msg('BELVEB_PROFILE_ABS_DAYS') }}</span>
                <button type="button" class="btn btn-ghost" @click="setDays(3)">{{ msg('BELVEB_PROFILE_ABS_D3') }}</button>
                <button type="button" class="btn btn-ghost" @click="setDays(5)">{{ msg('BELVEB_PROFILE_ABS_D5') }}</button>
                <button type="button" class="btn btn-ghost" @click="setDays(7)">{{ msg('BELVEB_PROFILE_ABS_D7') }}</button>
                <button type="button" class="btn btn-ghost" @click="setDays(14)">{{ msg('BELVEB_PROFILE_ABS_D14') }}</button>
            </div>
            <label class="flex items-start gap-2 text-body text-foreground"><input type="checkbox" v-model="absForm.open" @change="onAbsOpen">{{ msg('BELVEB_PROFILE_ABS_OPEN') }}</label>
            <p v-if="absSummary" class="text-body text-foreground">{{ absSummary }}</p>
            <div class="grid gap-3 sm:grid-cols-2">
                <label class="text-[15px] font-medium leading-[18px] text-primary" for="profile-abs-num">{{ msg('BELVEB_PROFILE_ABS_NUM') }} <span class="font-normal text-muted">{{ msg('BELVEB_PROFILE_HR_OPTIONAL') }}</span>
                    <input id="profile-abs-num" class="<?= $field ?>" type="text" maxlength="20" v-model="absForm.num">
                </label>
                <label class="text-[15px] font-medium leading-[18px] text-primary" for="profile-abs-sub">{{ msg('BELVEB_PROFILE_ABS_SUB') }} <span class="font-normal text-muted">{{ msg('BELVEB_PROFILE_HR_OPTIONAL') }}</span>
                    <select id="profile-abs-sub" class="<?= $field ?>" v-model="absForm.sub">
                        <option value="">{{ msg('BELVEB_PROFILE_ABS_NONE') }}</option>
                        <option v-if="saved.manager && saved.manager.name" :value="saved.manager.name">{{ saved.manager.name }}</option>
                    </select>
                </label>
            </div>
            <label class="flex items-start gap-2 text-body text-foreground"><input type="checkbox" v-model="absForm.notify">{{ msg('BELVEB_PROFILE_ABS_NOTIFY') }}<template v-if="saved.manager && saved.manager.name">: {{ saved.manager.name }}</template></label>
            <p class="text-body text-muted">{{ msg('BELVEB_PROFILE_ABS_VIS') }}</p>
            <p v-if="absError" class="text-[12px] leading-4 text-[var(--color-toast-error)]" role="alert">{{ msg('BELVEB_PROFILE_ABS_ERR') }}</p>
            <div class="flex flex-wrap gap-3">
                <button type="submit" class="btn btn-primary-sm">{{ msg('BELVEB_PROFILE_ABS_ADD') }}</button>
                <button type="button" class="btn btn-ghost" @click="absOpen = false">{{ msg('BELVEB_PROFILE_CANCEL') }}</button>
            </div>
        </form>
        <ul v-if="absences.length" class="mt-4 flex flex-col gap-3">
            <li v-for="item in absences" :key="item.id" class="flex flex-col gap-2 rounded-[12px] border border-border px-3 py-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="min-w-0">
                    <p class="text-body text-foreground"><b class="font-medium">{{ msg('BELVEB_PROFILE_ABS_SICK') }}</b> {{ absenceLabel(item) }}</p>
                    <p class="text-caption">{{ msg('BELVEB_PROFILE_PAGE_ONLY') }}</p>
                </div>
                <span class="flex gap-3">
                    <button type="button" class="font-medium text-primary underline" @click="editAbsence(item)">{{ msg('BELVEB_PROFILE_ABS_EDIT') }}</button>
                    <button type="button" class="font-medium text-primary underline" @click="dropAbsence(item.id)">{{ msg('BELVEB_PROFILE_ABS_DELETE') }}</button>
                </span>
            </li>
        </ul>
        <p v-else-if="!absOpen" class="mt-4 text-body text-muted">{{ msg('BELVEB_PROFILE_ABS_EMPTY') }}</p>
    </section>

    <section class="rounded-[16px] border border-[#e7e7f0] bg-white px-[13px] py-[30px] shadow-[0_1px_1px_rgba(0,0,0,0.05)]" aria-labelledby="profile-duties">
        <div class="flex flex-col gap-[19px]">
            <div class="flex flex-col items-start gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex min-w-0 items-start gap-3">
                    <span class="inline-flex size-[35px] shrink-0 items-center justify-center rounded-full bg-[#eef2ff]">
                        <img :src="assets.duties" width="21" height="21" alt="">
                    </span>
                    <div class="min-w-0">
                        <h2 id="profile-duties" class="text-[20px] font-medium leading-5 text-[#1f2937]">
                            {{ msg('BELVEB_PROFILE_DUTIES') }}
                            <button v-if="editing" type="button" class="ml-2 inline-flex items-center gap-1 align-middle text-[15px] font-medium text-muted" @click="openLock($event, 'BELVEB_PROFILE_LOCK_DUTIES', '')">
                                <span class="inline-flex" v-html="lockSvg"></span>{{ msg('BELVEB_PROFILE_LOCK_READ') }}
                            </button>
                        </h2>
                        <p v-if="saved.instruction && saved.instruction.meta" class="flex items-center gap-1 text-[15px] leading-5 text-[#9ca3af]">
                            <img :src="assets.instructionMark" width="15" height="15" alt="">
                            <span class="min-w-0">{{ saved.instruction.meta }}</span>
                        </p>
                    </div>
                </div>
                <button v-if="saved.instruction" type="button" class="inline-flex h-10 w-fit shrink-0 items-center gap-1 rounded-[10px] bg-[#6366f1] px-3 text-[15px] font-medium leading-4 text-white hover:bg-[#4f46e5]" @click="pop = null; modal = 'instruction'">
                    <img :src="assets.instruction" width="18" height="18" alt="">
                    {{ msg('BELVEB_PROFILE_INSTRUCTION') }}
                </button>
            </div>
            <p v-if="saved.instructionMissing" class="rounded-[12px] bg-[#f9fafb] p-3 text-[15px] leading-[18px] text-[#4b5563]">{{ msg('BELVEB_PROFILE_DUTIES_MISSING') }}</p>
            <p v-else-if="!saved.instruction || !saved.instruction.text" class="rounded-[12px] bg-[#f9fafb] p-3 text-[15px] leading-[18px] text-[#4b5563]">{{ msg('BELVEB_PROFILE_DUTIES_EMPTY') }}</p>
            <p v-else class="whitespace-pre-line rounded-[12px] bg-[#f9fafb] p-3 text-[15px] leading-[18px] text-[#4b5563]">{{ saved.instruction.text }}</p>
        </div>
    </section>

    <div v-if="editing" class="fixed inset-x-0 bottom-0 z-30 flex justify-center px-4 pb-4">
        <div class="flex w-full max-w-[1140px] flex-col gap-3 rounded-[16px] border border-border bg-white px-4 py-3 shadow-[0_10px_28px_rgba(16,17,49,0.12)] sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0 text-body text-foreground">
                <p v-if="!storedNames && !pageNames"><b class="font-medium">{{ msg('BELVEB_PROFILE_SAVE_EMPTY') }}</b></p>
                <p v-if="storedNames"><b class="font-medium">{{ msg('BELVEB_PROFILE_SAVE_STORED') }}</b> {{ storedNames }}</p>
                <p v-if="pageNames"><b class="font-medium">{{ msg('BELVEB_PROFILE_SAVE_PAGE') }}</b> {{ pageNames }}</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <button type="button" class="btn btn-ghost" :disabled="saving" @click="cancel">{{ msg('BELVEB_PROFILE_CANCEL') }}</button>
                <button type="button" class="btn btn-primary" :disabled="!isDirty || saving" @click="save">{{ storedNames ? msg('BELVEB_PROFILE_SAVE') : msg('BELVEB_PROFILE_KEEP') }}</button>
            </div>
        </div>
    </div>

    <div v-if="pop" ref="lockTip" class="dish-info-tip profile-lock-tip is-open" :style="{top: pop.top + 'px', left: pop.left + 'px'}" role="tooltip" @click.stop>
        <p class="font-medium">{{ msg('BELVEB_PROFILE_LOCK_READ') }}</p>
        <p class="mt-1">{{ pop.text }}</p>
        <button v-if="pop.hr" type="button" class="mt-2 font-medium text-primary underline" @click="openHr(pop.hr)">{{ msg('BELVEB_PROFILE_LOCK_ASK') }}</button>
    </div>

    <ui-modal v-if="payload.modal && modal === 'instruction' && saved.instruction" panel-class="w-full max-w-[672px]" labelled-by="profile-instruction-title" initial-focus="#profile-instruction-close" @close="modal = ''">
        <div class="flex max-h-[calc(100vh-2rem)] w-full flex-col overflow-y-auto rounded-[16px] bg-white">
            <div class="flex items-center justify-between gap-3 border-b border-border px-5 py-4">
                <h2 id="profile-instruction-title" class="min-w-0 text-[15px] font-medium leading-5 text-[#111827]">{{ saved.instruction.name }}</h2>
                <button type="button" class="inline-flex size-[30px] shrink-0 items-center justify-center rounded-full bg-tint hover:bg-canvas" :aria-label="msg('BELVEB_PROFILE_INSTRUCTION_CLOSE')" @click="modal = ''">
                    <img :src="assets.close" width="16" height="16" alt="">
                </button>
            </div>
            <div class="flex flex-col gap-4 p-5">
                <div v-if="instructionTiles.length" class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <div v-for="tile in instructionTiles" :key="tile.label" class="rounded-[8px] bg-tint p-2">
                        <p class="text-[13px] leading-4 text-muted">{{ msg(tile.label) }}</p>
                        <p class="text-[13px] leading-4 text-foreground">{{ tile.value }}</p>
                    </div>
                </div>
                <p v-if="saved.instruction.text" class="whitespace-pre-line text-[13px] leading-4 text-foreground">{{ saved.instruction.text }}</p>
                <div class="flex flex-wrap justify-end gap-2 border-t border-border pt-4">
                    <button id="profile-instruction-close" type="button" class="inline-flex h-11 items-center rounded-[8px] border border-border bg-white px-4 text-[15px] leading-4 text-foreground hover:bg-tint" @click="modal = ''">{{ msg('BELVEB_PROFILE_INSTRUCTION_CLOSE') }}</button>
                    <a v-if="saved.instruction.file" class="inline-flex h-11 items-center gap-1 rounded-[8px] bg-primary px-4 text-[15px] font-medium leading-4 text-white hover:bg-[#4f62d6]" :href="saved.instruction.file" target="_blank" rel="noopener noreferrer">
                        <img :src="assets.download" width="13" height="13" alt="">
                        {{ msg('BELVEB_PROFILE_INSTRUCTION_DOWNLOAD') }}
                    </a>
                </div>
            </div>
        </div>
    </ui-modal>

    <ui-modal v-if="payload.modal && modal === 'photo'" panel-class="w-full max-w-[640px]" labelled-by="profile-photo-title" initial-focus="#profile-photo-file" @close="modal = ''">
        <div class="w-full rounded-[16px] bg-white p-6">
            <h2 id="profile-photo-title" class="text-[20px] font-medium leading-7 text-heading">{{ msg('BELVEB_PROFILE_PHOTO_TITLE') }}</h2>
            <div class="mx-auto mt-4 size-[120px] overflow-hidden rounded-full bg-canvas">
                <img v-if="photoModal.preview" class="h-full w-full object-cover" :src="photoModal.preview" alt="">
            </div>
            <div class="mt-4 flex flex-wrap justify-center gap-3">
                <label id="profile-photo-file" class="btn btn-ghost cursor-pointer" tabindex="0">{{ msg('BELVEB_PROFILE_PHOTO_FILE') }}
                    <input class="sr-only" type="file" accept="image/jpeg,image/png,image/webp" @change="onPhotoFile">
                </label>
                <button type="button" class="btn btn-ghost" @click="resetPhoto">{{ msg('BELVEB_PROFILE_PHOTO_RESET') }}</button>
                <button type="button" class="btn btn-ghost" @click="removePhoto">{{ msg('BELVEB_PROFILE_PHOTO_REMOVE') }}</button>
            </div>
            <p class="mt-3 text-center text-caption">{{ msg('BELVEB_PROFILE_PHOTO_HINT') }}</p>
            <p v-if="photoModal.error" class="mt-2 text-center text-[12px] leading-4 text-[var(--color-toast-error)]" role="alert">{{ photoModal.error }}</p>
            <div class="mt-6 flex flex-wrap justify-end gap-3">
                <button type="button" class="btn btn-ghost" @click="modal = ''">{{ msg('BELVEB_PROFILE_CANCEL') }}</button>
                <button type="button" class="btn btn-primary" @click="applyPhoto">{{ msg('BELVEB_PROFILE_APPLY') }}</button>
            </div>
        </div>
    </ui-modal>

    <ui-modal v-if="payload.modal && modal === 'cover'" panel-class="w-full max-w-[640px]" labelled-by="profile-cover-title" initial-focus="#profile-cover-art" @close="modal = ''">
        <div class="w-full rounded-[16px] bg-white p-6">
            <h2 id="profile-cover-title" class="text-[20px] font-medium leading-7 text-heading">{{ msg('BELVEB_PROFILE_COVER_TITLE') }}</h2>
            <div class="relative mt-4 h-[120px] overflow-hidden rounded-[12px] bg-[#333740]">
                <img v-if="coverModal.kind === 'art' || (coverModal.kind === 'file' && !coverModal.url)" class="h-full w-full object-cover" :src="assets.cover" alt="">
                <img v-else-if="coverModal.kind === 'file'" class="h-full w-full object-cover" :src="coverModal.url" alt="">
                <div v-else-if="coverModal.kind === 'blue'" class="h-full bg-[linear-gradient(120deg,var(--color-header),var(--color-accent))]"></div>
                <div v-else-if="coverModal.kind === 'teal'" class="h-full bg-[linear-gradient(120deg,var(--color-header),var(--color-success))]"></div>
                <div v-else class="h-full bg-[linear-gradient(120deg,var(--color-heading),var(--color-muted))]"></div>
            </div>
            <div class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-5" role="radiogroup" :aria-label="msg('BELVEB_PROFILE_COVER_TITLE')">
                <button id="profile-cover-art" type="button" class="h-16 rounded-[12px] bg-cover bg-center" :style="{backgroundImage: 'url(' + assets.cover + ')'}" role="radio" :aria-checked="coverModal.kind === 'art' ? 'true' : 'false'" @click="pickCover('art')">{{ msg('BELVEB_PROFILE_COVER_ART') }}</button>
                <button type="button" class="h-16 rounded-[12px] bg-[linear-gradient(120deg,var(--color-header),var(--color-accent))] text-white" role="radio" :aria-checked="coverModal.kind === 'blue' ? 'true' : 'false'" @click="pickCover('blue')">{{ msg('BELVEB_PROFILE_COVER_BLUE') }}</button>
                <button type="button" class="h-16 rounded-[12px] bg-[linear-gradient(120deg,var(--color-header),var(--color-success))] text-white" role="radio" :aria-checked="coverModal.kind === 'teal' ? 'true' : 'false'" @click="pickCover('teal')">{{ msg('BELVEB_PROFILE_COVER_TEAL') }}</button>
                <button type="button" class="h-16 rounded-[12px] bg-[linear-gradient(120deg,var(--color-heading),var(--color-muted))] text-white" role="radio" :aria-checked="coverModal.kind === 'graphite' ? 'true' : 'false'" @click="pickCover('graphite')">{{ msg('BELVEB_PROFILE_COVER_GRAPHITE') }}</button>
                <label class="flex h-16 cursor-pointer items-center justify-center rounded-[12px] border border-border text-center text-[12px] text-heading">{{ msg('BELVEB_PROFILE_COVER_UPLOAD') }}
                    <input class="sr-only" type="file" accept="image/jpeg,image/png,image/webp" @change="onCoverFile">
                </label>
            </div>
            <p class="mt-3 text-caption">{{ msg('BELVEB_PROFILE_COVER_HINT') }}</p>
            <p v-if="coverModal.error" class="mt-2 text-[12px] leading-4 text-[var(--color-toast-error)]" role="alert">{{ coverModal.error }}</p>
            <div class="mt-6 flex flex-wrap justify-end gap-3">
                <button type="button" class="btn btn-ghost" @click="modal = ''">{{ msg('BELVEB_PROFILE_CANCEL') }}</button>
                <button type="button" class="btn btn-primary" @click="applyCover">{{ msg('BELVEB_PROFILE_APPLY') }}</button>
            </div>
        </div>
    </ui-modal>

    <ui-modal v-if="payload.modal && modal === 'hr'" panel-class="w-full max-w-[640px]" labelled-by="profile-hr-title" initial-focus="#profile-hr-value" @close="modal = ''">
        <form class="w-full rounded-[16px] bg-white p-6" @submit.prevent="sendHr">
            <h2 id="profile-hr-title" class="text-[20px] font-medium leading-7 text-heading">{{ msg('BELVEB_PROFILE_HR_TITLE') }}</h2>
            <p class="mt-2 text-body text-muted">{{ msg('BELVEB_PROFILE_HR_LEAD') }}</p>
            <label class="mt-4 block text-[15px] font-medium leading-[18px] text-primary" for="profile-hr-field">{{ msg('BELVEB_PROFILE_HR_FIELD') }}
                <select id="profile-hr-field" class="<?= $field ?>" v-model="hrField">
                    <option value="department">{{ msg('BELVEB_PROFILE_HR_DEPARTMENT') }}</option>
                    <option value="position">{{ msg('BELVEB_PROFILE_HR_POSITION') }}</option>
                    <option value="office">{{ msg('BELVEB_PROFILE_HR_OFFICE') }}</option>
                    <option value="manager">{{ msg('BELVEB_PROFILE_HR_MANAGER') }}</option>
                    <option value="fio">{{ msg('BELVEB_PROFILE_HR_FIO') }}</option>
                    <option value="other">{{ msg('BELVEB_PROFILE_HR_OTHER') }}</option>
                </select>
            </label>
            <label class="mt-3 block text-[15px] font-medium leading-[18px] text-primary" for="profile-hr-value">{{ msg('BELVEB_PROFILE_HR_VALUE') }}
                <input id="profile-hr-value" class="<?= $field ?>" :class="hrError ? 'border-[var(--color-toast-error)]' : ''" type="text" maxlength="120" :placeholder="msg('BELVEB_PROFILE_HR_VALUE_PLACEHOLDER')" v-model="hrValue">
            </label>
            <p v-if="hrError" class="mt-1 text-[12px] leading-4 text-[var(--color-toast-error)]" role="alert">{{ msg('BELVEB_PROFILE_HR_EMPTY') }}</p>
            <label class="mt-3 block text-[15px] font-medium leading-[18px] text-primary" for="profile-hr-note">{{ msg('BELVEB_PROFILE_HR_NOTE') }} <span class="font-normal text-muted">{{ msg('BELVEB_PROFILE_HR_OPTIONAL') }}</span>
                <textarea id="profile-hr-note" class="<?= $field ?> h-auto min-h-[72px] py-3" rows="2" maxlength="300" :placeholder="msg('BELVEB_PROFILE_HR_NOTE_PLACEHOLDER')" v-model="hrNote"></textarea>
            </label>
            <div class="mt-6 flex flex-wrap justify-end gap-3">
                <button type="button" class="btn btn-ghost" @click="modal = ''">{{ msg('BELVEB_PROFILE_CANCEL') }}</button>
                <button type="submit" class="btn btn-primary">{{ msg('BELVEB_PROFILE_HR_ASK') }}</button>
            </div>
        </form>
    </ui-modal>

    <ui-modal v-if="payload.modal && modal === 'discard'" panel-class="w-full max-w-[448px]" labelled-by="profile-discard-title" initial-focus="#profile-discard-keep" @close="modal = ''">
        <div class="w-full rounded-[16px] bg-white p-6">
            <h2 id="profile-discard-title" class="text-[20px] font-medium leading-7 text-heading">{{ msg('BELVEB_PROFILE_DISCARD_TITLE') }}</h2>
            <p class="mt-2 text-body text-muted">{{ msg('BELVEB_PROFILE_DISCARD_TEXT') }}</p>
            <div class="mt-6 flex flex-wrap justify-end gap-3">
                <button id="profile-discard-keep" type="button" class="btn btn-ghost" @click="modal = ''">{{ msg('BELVEB_PROFILE_DISCARD_KEEP') }}</button>
                <button type="button" class="btn btn-primary" @click="confirmDiscard">{{ msg('BELVEB_PROFILE_DISCARD_OK') }}</button>
            </div>
        </div>
    </ui-modal>

    <teleport v-if="slotReady" to="#profile-sidebar-edit">
        <div class="flex flex-col gap-5">
            <section class="sidebar-block card flex flex-col gap-4 px-[21px] py-6">
                <h2 class="text-heading">{{ msg('BELVEB_PROFILE_VIS_TITLE') }}</h2>
                <p class="text-body text-muted">{{ msg('BELVEB_PROFILE_VIS_LEAD') }}</p>
                <div v-for="item in visibility" :key="item.key" class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[15px] font-medium leading-5 text-heading" :id="'profile-vis-' + item.key">{{ msg(item.title) }}</p>
                        <p class="text-caption">{{ msg(item.hint) }}</p>
                    </div>
                    <button type="button" class="relative h-6 w-11 shrink-0 rounded-full" :class="draft && draft.pv[item.key] ? 'bg-accent' : 'bg-border'" role="switch" :aria-checked="draft && draft.pv[item.key] ? 'true' : 'false'" :aria-labelledby="'profile-vis-' + item.key" @click="toggleVis(item.key)">
                        <span class="absolute top-0.5 size-5 rounded-full bg-white" :class="draft && draft.pv[item.key] ? 'right-0.5' : 'left-0.5'"></span>
                    </button>
                </div>
            </section>
            <section class="sidebar-block card flex flex-col gap-3 px-[21px] py-6">
                <h2 class="text-heading">{{ msg('BELVEB_PROFILE_WHAT_TITLE') }}</h2>
                <p class="text-[15px] font-medium text-heading">{{ msg('BELVEB_PROFILE_WHAT_SELF') }}</p>
                <ul class="flex flex-col gap-2 text-body text-foreground">
                    <li>{{ msg('BELVEB_PROFILE_WHAT_PHOTO') }}</li>
                    <li>{{ msg('BELVEB_PROFILE_WHAT_PHONE') }}</li>
                    <li>{{ msg('BELVEB_PROFILE_WHAT_SICK') }}</li>
                </ul>
                <p class="text-[15px] font-medium text-heading">{{ msg('BELVEB_PROFILE_WHAT_HR') }}</p>
                <ul class="flex flex-col gap-2 text-body text-foreground">
                    <li>{{ msg('BELVEB_PROFILE_WHAT_NAME') }}</li>
                    <li>{{ msg('BELVEB_PROFILE_WHAT_JOB') }}</li>
                    <li>{{ msg('BELVEB_PROFILE_WHAT_BOSS') }}</li>
                    <li>{{ msg('BELVEB_PROFILE_WHAT_DUTIES') }}</li>
                </ul>
            </section>
        </div>
    </teleport>
</div>
</template>
<script>
(function () {
    var LOCK_SVG = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"></rect><path d="M8 11V8a4 4 0 018 0v3"></path></svg>';
    var HR_KEYS = {
        fio: 'BELVEB_PROFILE_HR_FIO',
        position: 'BELVEB_PROFILE_HR_POSITION',
        department: 'BELVEB_PROFILE_HR_DEPARTMENT',
        office: 'BELVEB_PROFILE_HR_OFFICE',
        manager: 'BELVEB_PROFILE_HR_MANAGER',
        other: 'BELVEB_PROFILE_HR_OTHER',
    };

    function msg(key) {
        return (window.BX && BX.message(key)) || '';
    }

    function phoneDigits(raw) {
        var digits = String(raw || '').replace(/\D/g, '');
        if (digits.indexOf('375') === 0) {
            digits = digits.slice(3);
        }

        return digits.slice(0, 9);
    }

    function formatPhone(digits) {
        var text = '+375';
        if (digits.length) {
            text += ' (' + digits.slice(0, 2);
        }
        if (digits.length >= 2) {
            text += ')';
        }
        if (digits.length > 2) {
            text += ' ' + digits.slice(2, 5);
        }
        if (digits.length > 5) {
            text += '-' + digits.slice(5, 7);
        }
        if (digits.length > 7) {
            text += '-' + digits.slice(7, 9);
        }

        return text;
    }

    function phoneOk(value, stored) {
        if (!value || value === stored) {
            return true;
        }

        return phoneDigits(value).length === 9;
    }

    function imageProblem(file, maxBytes) {
        if (!file) {
            return 'type';
        }
        var parts = String(file.name || '').toLowerCase().split('.');
        var ext = parts.length > 1 ? parts.pop() : '';
        if (['jpg', 'jpeg', 'png', 'webp'].indexOf(ext) < 0 || file.size > maxBytes || file.size < 1) {
            return 'type';
        }

        return '';
    }

    function isoDate(date) {
        var month = String(date.getMonth() + 1).padStart(2, '0');
        var day = String(date.getDate()).padStart(2, '0');

        return date.getFullYear() + '-' + month + '-' + day;
    }

    function addDays(iso, days) {
        var parts = String(iso || '').split('-');
        if (parts.length !== 3) {
            return '';
        }
        var date = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
        date.setDate(date.getDate() + days);

        return isoDate(date);
    }

    function showDate(iso) {
        var parts = String(iso || '').split('-');

        return parts.length === 3 ? parts[2] + '.' + parts[1] + '.' + parts[0] : '';
    }

    function revoke(url) {
        if (url && String(url).indexOf('blob:') === 0) {
            URL.revokeObjectURL(url);
        }
    }

    function copyPv(pv) {
        return {cover: !!(pv && pv.cover), phone: !!(pv && pv.phone), birth: !!(pv && pv.birth)};
    }

    function instructionCard(raw) {
        if (!raw || typeof raw !== 'object') {
            return null;
        }

        return {
            name: raw.NAME || '',
            text: raw.TEXT || '',
            version: raw.VERSION || '',
            approved: raw.APPROVED || '',
            approvedBy: raw.APPROVED_BY || '',
            acknowledged: raw.ACKNOWLEDGED || '',
            file: raw.FILE || '',
            meta: raw.META || '',
        };
    }

    function seed(card) {
        var manager = card.MANAGER && typeof card.MANAGER === 'object' ? card.MANAGER : null;

        return {
            name: card.NAME || '',
            position: card.POSITION || '',
            tabel: card.TABEL || '',
            photo: card.PHOTO || '',
            email: card.EMAIL || '',
            phone: card.PHONE || '',
            phoneHref: card.PHONE_HREF || '',
            inner: card.INNER_PHONE || '',
            department: card.DEPARTMENT || '',
            address: card.ADDRESS || '',
            dutiesEmpty: !!card.DUTIES_EMPTY,
            instructionMissing: !!card.INSTRUCTION_MISSING,
            instruction: instructionCard(card.INSTRUCTION),
            manager: manager ? {
                name: manager.NAME || '',
                position: manager.POSITION || '',
                photo: manager.PHOTO || '',
                email: manager.EMAIL || '',
                phone: manager.PHONE || '',
                phoneHref: manager.PHONE_HREF || '',
            } : null,
            cover: 'art',
            coverUrl: '',
            pv: {cover: true, phone: true, birth: true},
        };
    }

    function blankAbsence() {
        return {id: 0, start: '', end: '', open: false, num: '', sub: '', notify: true};
    }

    function withSession(url) {
        var target = new URL(url, window.location.origin);
        target.searchParams.set('sessid', BX.bitrix_sessid());

        return target.pathname + target.search;
    }

    function markLower(on) {
        document.querySelectorAll('.profile-lower').forEach(function (node) {
            node.classList.remove('profile-lower');
        });
        document.body.classList.toggle('profile-edit', on);
        if (!on) {
            return;
        }
        var root = document.getElementById('profile-header-app');
        if (!root) {
            return;
        }
        var sib = root.nextElementSibling;
        while (sib) {
            sib.classList.add('profile-lower');
            sib = sib.nextElementSibling;
        }
        var parent = root.parentElement;
        if (!parent) {
            return;
        }
        sib = parent.nextElementSibling;
        while (sib) {
            sib.classList.add('profile-lower');
            sib = sib.nextElementSibling;
        }
    }

    BX.Vue3.BitrixVue.mutableComponent('profile-header', {
        props: {
            payload: {type: Object, required: true},
        },
        data: function () {
            return {
                saved: seed(this.payload.card || {}),
                editing: false,
                draft: null,
                photoFile: null,
                photoRemoved: false,
                photoPreview: '',
                saving: false,
                phoneError: false,
                modal: '',
                pop: null,
                slotReady: false,
                lockSvg: LOCK_SVG,
                photoModal: {file: null, removed: false, preview: '', error: ''},
                coverModal: {kind: 'art', url: '', error: ''},
                hr: null,
                hrField: 'department',
                hrValue: '',
                hrNote: '',
                hrError: false,
                absences: [],
                absSeq: 1,
                absOpen: false,
                absForm: blankAbsence(),
                absError: false,
                visibility: [
                    {key: 'cover', title: 'BELVEB_PROFILE_VIS_COVER', hint: 'BELVEB_PROFILE_VIS_COVER_HINT'},
                    {key: 'phone', title: 'BELVEB_PROFILE_VIS_PHONE', hint: 'BELVEB_PROFILE_VIS_PHONE_HINT'},
                    {key: 'birth', title: 'BELVEB_PROFILE_VIS_BIRTH', hint: 'BELVEB_PROFILE_VIS_BIRTH_HINT'},
                ],
            };
        },
        computed: {
            canEdit: function () {
                return !!this.payload.canEdit;
            },
            assets: function () {
                return this.payload.assets || {};
            },
            shownCover: function () {
                var source = this.editing && this.draft ? this.draft : this.saved;
                if (!this.editing && source.pv && !source.pv.cover) {
                    return 'art';
                }
                if (source.cover === 'file' && source.coverUrl) {
                    return 'file';
                }
                if (source.cover === 'blue' || source.cover === 'teal' || source.cover === 'graphite') {
                    return source.cover;
                }

                return 'art';
            },
            shownCoverUrl: function () {
                var source = this.editing && this.draft ? this.draft : this.saved;

                return source.coverUrl || '';
            },
            avatarSrc: function () {
                if (!this.editing) {
                    return this.saved.photo;
                }
                if (this.photoRemoved) {
                    return '';
                }

                return this.photoPreview || this.saved.photo;
            },
            storedList: function () {
                if (!this.draft) {
                    return [];
                }
                var list = [];
                if (this.draft.phone !== this.saved.phone) {
                    list.push(msg('BELVEB_PROFILE_DIRTY_PHONE'));
                }
                if (this.photoFile || (this.photoRemoved && this.saved.photo)) {
                    list.push(msg('BELVEB_PROFILE_DIRTY_PHOTO'));
                }

                return list;
            },
            pageList: function () {
                if (!this.draft) {
                    return [];
                }
                var list = [];
                if (this.draft.cover !== this.saved.cover || this.draft.coverUrl !== this.saved.coverUrl) {
                    list.push(msg('BELVEB_PROFILE_DIRTY_COVER'));
                }
                if (this.draft.pv.cover !== this.saved.pv.cover) {
                    list.push(msg('BELVEB_PROFILE_DIRTY_COVER_VIS'));
                }
                if (this.draft.pv.phone !== this.saved.pv.phone) {
                    list.push(msg('BELVEB_PROFILE_DIRTY_PHONE_VIS'));
                }
                if (this.draft.pv.birth !== this.saved.pv.birth) {
                    list.push(msg('BELVEB_PROFILE_DIRTY_BIRTH'));
                }

                return list;
            },
            isDirty: function () {
                return this.storedList.length > 0 || this.pageList.length > 0;
            },
            storedNames: function () {
                return this.storedList.join(', ');
            },
            pageNames: function () {
                return this.pageList.join(', ');
            },
            instructionTiles: function () {
                var item = this.saved.instruction;
                if (!item) {
                    return [];
                }
                var tiles = [];
                if (item.version) {
                    tiles.push({label: 'BELVEB_PROFILE_INSTRUCTION_VERSION', value: item.version});
                }
                if (item.approved) {
                    tiles.push({label: 'BELVEB_PROFILE_INSTRUCTION_APPROVED', value: item.approved});
                }
                if (item.approvedBy) {
                    tiles.push({label: 'BELVEB_PROFILE_INSTRUCTION_APPROVED_BY', value: item.approvedBy});
                }
                if (item.acknowledged) {
                    tiles.push({label: 'BELVEB_PROFILE_INSTRUCTION_ACK', value: item.acknowledged});
                }

                return tiles;
            },
            absSummary: function () {
                var form = this.absForm;
                if (!form.start) {
                    return '';
                }
                if (form.open) {
                    return showDate(form.start);
                }
                if (!form.end) {
                    return showDate(form.start);
                }

                return showDate(form.start) + ' — ' + showDate(form.end);
            },
        },
        mounted: function () {
            this.slotReady = !!document.getElementById('profile-sidebar-edit');
            this.onDocClick = function (event) {
                if (!this.pop) {
                    return;
                }
                var tip = this.$refs.lockTip;
                if (tip && tip.contains(event.target)) {
                    return;
                }
                this.pop = null;
            }.bind(this);
            this.onKey = function (event) {
                if (event.key === 'Escape' && this.pop) {
                    this.pop = null;
                }
            }.bind(this);
            this.onScroll = function () {
                this.pop = null;
            }.bind(this);
            this.onBeforeUnload = function (event) {
                if (this.editing && this.isDirty) {
                    event.preventDefault();
                    event.returnValue = '';
                }
            }.bind(this);
            document.addEventListener('click', this.onDocClick);
            document.addEventListener('keydown', this.onKey);
            window.addEventListener('scroll', this.onScroll, true);
            window.addEventListener('beforeunload', this.onBeforeUnload);
        },
        beforeUnmount: function () {
            document.removeEventListener('click', this.onDocClick);
            document.removeEventListener('keydown', this.onKey);
            window.removeEventListener('scroll', this.onScroll, true);
            window.removeEventListener('beforeunload', this.onBeforeUnload);
            markLower(false);
        },
        methods: {
            msg: msg,
            toast: function (kind, key) {
                if (window.BX && BX.BelvebToast) {
                    BX.BelvebToast.show(kind, msg(key));
                }
            },
            toastText: function (kind, text) {
                if (window.BX && BX.BelvebToast) {
                    BX.BelvebToast.show(kind, text);
                }
            },
            enter: function () {
                if (!this.canEdit || this.editing) {
                    return;
                }
                this.draft = {
                    phone: this.saved.phone,
                    cover: this.saved.cover,
                    coverUrl: this.saved.coverUrl,
                    pv: copyPv(this.saved.pv),
                };
                this.photoFile = null;
                this.photoRemoved = false;
                this.photoPreview = this.saved.photo;
                this.phoneError = false;
                this.editing = true;
                markLower(true);
            },
            leave: function () {
                var keepCover = this.saved.coverUrl;
                if (this.photoPreview && this.photoPreview !== this.saved.photo) {
                    revoke(this.photoPreview);
                }
                if (this.draft && this.draft.coverUrl && this.draft.coverUrl !== keepCover) {
                    revoke(this.draft.coverUrl);
                }
                if (this.coverModal.url && this.coverModal.url !== keepCover && !(this.draft && this.coverModal.url === this.draft.coverUrl)) {
                    revoke(this.coverModal.url);
                }
                this.editing = false;
                this.draft = null;
                this.photoFile = null;
                this.photoRemoved = false;
                this.photoPreview = '';
                this.modal = '';
                this.pop = null;
                this.absOpen = false;
                markLower(false);
            },
            cancel: function () {
                if (this.isDirty) {
                    this.modal = 'discard';
                    this.pop = null;
                    return;
                }
                this.leave();
            },
            confirmDiscard: function () {
                this.leave();
                this.toast('success', 'BELVEB_PROFILE_CANCELLED');
            },
            openLock: function (event, key, hr) {
                event.stopPropagation();
                var button = event.currentTarget;
                if (this.pop && this.pop.anchor === button) {
                    this.pop = null;
                    return;
                }
                var rect = button.getBoundingClientRect();
                this.pop = {
                    anchor: button,
                    text: msg(key),
                    hr: hr || '',
                    top: rect.bottom + 6,
                    left: Math.max(8, Math.min(rect.left, window.innerWidth - 256)),
                };
            },
            onPhone: function (event) {
                var digits = phoneDigits(event.target.value);
                this.draft.phone = digits.length ? formatPhone(digits) : '';
                event.target.value = this.draft.phone;
                this.phoneError = false;
            },
            toggleVis: function (key) {
                if (!this.draft) {
                    return;
                }
                this.draft.pv[key] = !this.draft.pv[key];
            },
            openPhoto: function () {
                this.photoModal = {
                    file: this.photoFile,
                    removed: this.photoRemoved,
                    preview: this.photoRemoved ? '' : (this.photoPreview || this.saved.photo),
                    error: '',
                };
                this.pop = null;
                this.modal = 'photo';
            },
            onPhotoFile: function (event) {
                var file = event.target.files && event.target.files[0];
                event.target.value = '';
                if (!file) {
                    return;
                }
                if (imageProblem(file, this.payload.maxBytes)) {
                    this.photoModal.error = msg('BELVEB_PROFILE_PHOTO_BAD');
                    return;
                }
                if (this.photoModal.preview !== this.photoPreview) {
                    revoke(this.photoModal.preview);
                }
                this.photoModal.file = file;
                this.photoModal.removed = false;
                this.photoModal.preview = URL.createObjectURL(file);
                this.photoModal.error = '';
            },
            resetPhoto: function () {
                if (this.photoModal.preview !== this.saved.photo && this.photoModal.preview !== this.photoPreview) {
                    revoke(this.photoModal.preview);
                }
                this.photoModal = {file: null, removed: false, preview: this.saved.photo, error: ''};
            },
            removePhoto: function () {
                if (this.photoModal.preview !== this.photoPreview) {
                    revoke(this.photoModal.preview);
                }
                this.photoModal = {file: null, removed: true, preview: '', error: ''};
            },
            applyPhoto: function () {
                this.photoFile = this.photoModal.file;
                this.photoRemoved = !!this.photoModal.removed && !this.photoModal.file;
                if (this.photoPreview !== this.saved.photo && this.photoPreview !== this.photoModal.preview) {
                    revoke(this.photoPreview);
                }
                this.photoPreview = this.photoModal.preview;
                this.modal = '';
            },
            coverUrlIsDraftOnly: function (url) {
                if (!url || url === this.saved.coverUrl) {
                    return false;
                }

                return !(this.draft && url === this.draft.coverUrl);
            },
            openCover: function () {
                var source = this.draft || this.saved;
                this.coverModal = {kind: source.cover, url: source.coverUrl, error: ''};
                this.pop = null;
                this.modal = 'cover';
            },
            pickCover: function (kind) {
                if (this.coverModal.kind === 'file' && this.coverUrlIsDraftOnly(this.coverModal.url)) {
                    revoke(this.coverModal.url);
                }
                this.coverModal.kind = kind;
                this.coverModal.url = '';
                this.coverModal.error = '';
            },
            onCoverFile: function (event) {
                var file = event.target.files && event.target.files[0];
                event.target.value = '';
                if (!file) {
                    return;
                }
                if (imageProblem(file, this.payload.maxBytes)) {
                    this.coverModal.error = msg('BELVEB_PROFILE_PHOTO_BAD');
                    return;
                }
                if (this.coverModal.kind === 'file' && this.coverUrlIsDraftOnly(this.coverModal.url)) {
                    revoke(this.coverModal.url);
                }
                this.coverModal.kind = 'file';
                this.coverModal.url = URL.createObjectURL(file);
                this.coverModal.error = '';
            },
            applyCover: function () {
                if (!this.draft) {
                    return;
                }
                if (this.draft.cover === 'file' && this.draft.coverUrl && this.draft.coverUrl !== this.saved.coverUrl && this.draft.coverUrl !== this.coverModal.url) {
                    revoke(this.draft.coverUrl);
                }
                this.draft.cover = this.coverModal.kind;
                this.draft.coverUrl = this.coverModal.kind === 'file' ? this.coverModal.url : '';
                this.modal = '';
            },
            openHr: function (field) {
                this.hrField = HR_KEYS[field] ? field : 'department';
                this.hrValue = '';
                this.hrNote = '';
                this.hrError = false;
                this.pop = null;
                this.modal = 'hr';
            },
            sendHr: function () {
                var value = this.hrValue.trim();
                if (!value) {
                    this.hrError = true;
                    return;
                }
                // shortcut: HR request stays in this page until reload, send it when an inbox exists
                this.hr = {field: this.hrField, value: value, note: this.hrNote.trim()};
                this.modal = '';
                this.toast('success', 'BELVEB_PROFILE_HR_SENT');
            },
            onAbsOpen: function () {
                if (this.absForm.open) {
                    this.absForm.end = '';
                }
            },
            openAbsence: function () {
                this.absForm = blankAbsence();
                this.absError = false;
                this.absOpen = true;
            },
            setDays: function (days) {
                var start = this.absForm.start || isoDate(new Date());
                this.absForm.start = start;
                if (!this.absForm.open) {
                    this.absForm.end = addDays(start, days - 1);
                }
            },
            storeAbsence: function () {
                var form = this.absForm;
                if (!form.start || (!form.open && (!form.end || form.end < form.start))) {
                    this.absError = true;
                    return;
                }
                var next = {
                    id: form.id || this.absSeq,
                    start: form.start,
                    end: form.open ? '' : form.end,
                    open: !!form.open,
                    num: form.num.trim(),
                    sub: form.sub,
                    notify: !!form.notify,
                };
                if (!form.id) {
                    this.absSeq += 1;
                    this.absences.push(next);
                } else {
                    this.absences = this.absences.map(function (item) {
                        return item.id === next.id ? next : item;
                    });
                }
                this.absOpen = false;
            },
            editAbsence: function (item) {
                this.absForm = {
                    id: item.id,
                    start: item.start,
                    end: item.end,
                    open: item.open,
                    num: item.num,
                    sub: item.sub,
                    notify: item.notify,
                };
                this.absError = false;
                this.absOpen = true;
            },
            dropAbsence: function (id) {
                this.absences = this.absences.filter(function (item) {
                    return item.id !== id;
                });
            },
            absenceLabel: function (item) {
                if (item.open) {
                    return showDate(item.start);
                }

                return showDate(item.start) + ' — ' + showDate(item.end);
            },
            keepPrototype: function () {
                if (this.saved.coverUrl && this.saved.coverUrl !== this.draft.coverUrl) {
                    revoke(this.saved.coverUrl);
                }
                this.saved.cover = this.draft.cover;
                this.saved.coverUrl = this.draft.coverUrl;
                this.saved.pv = copyPv(this.draft.pv);
            },
            save: function () {
                if (!this.draft || !this.isDirty || this.saving) {
                    return;
                }
                this.phoneError = !phoneOk(this.draft.phone, this.saved.phone);
                if (this.phoneError) {
                    return;
                }
                var phoneChanged = this.draft.phone !== this.saved.phone;
                var photoChanged = !!this.photoFile || (this.photoRemoved && !!this.saved.photo);
                if (!phoneChanged && !photoChanged) {
                    this.keepPrototype();
                    this.leave();
                    this.toast('success', 'BELVEB_PROFILE_SAVED_LOCAL');
                    return;
                }
                var self = this;
                var data = new FormData();
                data.append('sessid', BX.bitrix_sessid());
                data.append('signedParameters', this.payload.signedParameters || '');
                data.append('phone', this.draft.phone);
                if (this.photoFile) {
                    data.append('photo', this.photoFile);
                } else if (this.photoRemoved) {
                    data.append('removePhoto', 'Y');
                }
                this.saving = true;
                var xhr = new XMLHttpRequest();
                xhr.open('POST', withSession(this.payload.saveUrl));
                xhr.withCredentials = true;
                xhr.onload = function () {
                    self.saving = false;
                    var body = {};
                    try {
                        body = JSON.parse(xhr.responseText || '{}');
                    } catch (error) {
                        body = {};
                    }
                    if (body.status === 'success' && body.data) {
                        var localToo = false;
                        if (self.draft) {
                            var pv = self.draft.pv;
                            var savedPv = self.saved.pv;
                            localToo = self.draft.cover !== self.saved.cover
                                || self.draft.coverUrl !== self.saved.coverUrl
                                || pv.cover !== savedPv.cover
                                || pv.phone !== savedPv.phone
                                || pv.birth !== savedPv.birth;
                            self.keepPrototype();
                        }
                        self.saved.phone = body.data.PHONE || '';
                        self.saved.phoneHref = body.data.PHONE_HREF || '';
                        self.saved.photo = body.data.PHOTO || '';
                        if (self.editing) {
                            self.leave();
                        }
                        self.toast('success', localToo ? 'BELVEB_PROFILE_SAVED_MIXED' : 'BELVEB_PROFILE_SAVED');
                        return;
                    }
                    var errorText = body.errors && body.errors[0] && body.errors[0].message;
                    self.toastText('error', errorText || msg('BELVEB_PROFILE_SAVE_FAIL'));
                };
                xhr.onerror = function () {
                    self.saving = false;
                    self.toast('error', 'BELVEB_PROFILE_SAVE_FAIL');
                };
                xhr.send(data);
            },
        },
        template: '#profile-header-card',
    });
})();
</script>
