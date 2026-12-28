<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$field = 'mt-1 h-[42px] w-full rounded-[12px] border border-border bg-white px-3 text-body text-foreground outline-none focus:border-primary';
?>
<template id="profile-header-card">
<div class="flex flex-col gap-6">
    <p v-if="editing" class="flex gap-3 rounded-[16px] border border-border bg-tint px-4 py-3 text-body text-foreground" role="status">
        <span class="min-w-0">
            <b class="font-medium">{{ msg('BELVEB_PROFILE_EDIT_NOTE_TITLE') }}</b>
            {{ msg('BELVEB_PROFILE_EDIT_NOTE') }}
        </span>
    </p>

    <section class="overflow-hidden rounded-[16px] border border-[#e7e7f0] bg-white" aria-labelledby="profile-name">
        <div class="profile-cover-frame relative bg-[#333740] text-white">
            <img v-if="shownCover.url && !shownCover.css" class="absolute inset-0 h-full w-full max-w-none object-cover" :class="shownCover.kind === 'default' ? 'profile-cover' : ''" :style="shownCover.kind === 'default' ? null : {objectPosition: 'center'}" :src="shownCover.url" alt="">
            <div v-else-if="shownCover.css" class="absolute inset-0" :style="{backgroundImage: shownCover.css}"></div>
            <div class="absolute inset-0" :style="{background: 'rgba(16,17,49,' + (shownCover.dim / 100) + ')'}"></div>
            <div class="relative z-[1] flex flex-col gap-4 sm:flex-row sm:items-center sm:gap-8">
                <div class="relative w-fit shrink-0">
                    <belveb-avatar class="[--avatar-size:110px] xl:[--avatar-size:130px]" ring :view="profileAvatar"></belveb-avatar>
                    <p v-if="canEdit && !editing && saved.hints.avatar" class="mt-1 text-center text-caption text-white/80">{{ msg('BELVEB_PROFILE_HINT_AVATAR') }}</p>
                    <button v-if="editing && canEditPhoto" type="button" class="icon-button absolute right-0 bottom-0 size-10 bg-white" :aria-label="msg('BELVEB_PROFILE_EDIT_PHOTO')" @click="openPhoto">
                        <img :src="assets.editDark" width="16" height="16" alt="">
                    </button>
                </div>
                <div class="flex min-w-0 flex-1 flex-col gap-[5px]">
                    <div class="flex min-w-0 flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <p v-if="!editing && saved.absence" class="profile-absence-badge">
                                <img v-if="absenceBadgeIcon(saved.absence)" class="profile-absence-badge__icon" :src="absenceBadgeIcon(saved.absence).src" :width="absenceBadgeIcon(saved.absence).width" :height="absenceBadgeIcon(saved.absence).height" alt="" aria-hidden="true">
                                <span>{{ saved.absence.label }}</span>
                            </p>
                            <h1 id="profile-name" class="text-[24px] font-medium leading-[28px] text-white xl:text-[30px]">{{ saved.name }}</h1>
                            <p v-if="saved.position" class="mt-[5px] text-[18px] leading-[18px] text-white xl:text-[20px]">{{ saved.position }}</p>
                        </div>
                        <div v-if="editing" class="profile-cover-save">
                            <span class="profile-edit-mode">
                                {{ msg('BELVEB_PROFILE_MODE') }}
                                <span class="badge-online"></span>
                            </span>
                            <button type="button" class="btn profile-cover-edit h-10 rounded-[24px] px-4 text-[15px] font-medium leading-[15px]" @click="openCover">
                                {{ msg('BELVEB_PROFILE_COVER') }}
                            </button>
                            <p class="profile-cover-save__status">
                                <template v-if="!storedNames && !pageNames">{{ msg('BELVEB_PROFILE_SAVE_EMPTY') }}</template>
                                <template v-if="storedNames">{{ msg('BELVEB_PROFILE_SAVE_STORED') }} {{ storedNames }}</template>
                                <template v-if="pageNames">{{ msg('BELVEB_PROFILE_SAVE_PAGE') }} {{ pageNames }}</template>
                            </p>
                            <button type="button" class="btn profile-cover-payslip h-10 rounded-[24px] px-4 text-[15px] font-medium leading-[15px]" :disabled="saving" @click="cancel">{{ msg('BELVEB_PROFILE_CANCEL') }}</button>
                            <button type="button" class="btn profile-cover-edit h-10 rounded-[24px] px-4 text-[15px] font-medium leading-[15px]" :disabled="!isDirty || saving" @click="save">{{ storedNames ? msg('BELVEB_PROFILE_SAVE') : msg('BELVEB_PROFILE_KEEP') }}</button>
                        </div>
                        <div v-else class="flex w-full shrink-0 flex-col gap-[10px] sm:w-[227px]">
                            <button v-if="canEdit" type="button" class="btn profile-cover-edit h-10 gap-[6px] rounded-[24px] bg-white px-4 text-[15px] font-medium leading-[15px] text-heading" @click="enter">
                                <span class="profile-cover-edit-icon"></span>
                                {{ msg('BELVEB_PROFILE_EDIT') }}
                            </button>
                            <a v-if="canEdit" class="btn profile-cover-payslip h-10 rounded-[24px] border border-white bg-transparent px-4 text-[15px] font-medium leading-[15px] text-white" href="#">{{ msg('BELVEB_PROFILE_PAYSLIP') }}</a>
                        </div>
                    </div>
                    <p v-if="saved.tabel" class="text-[15px] leading-[18px] text-white/80">{{ msg('BELVEB_PROFILE_NUMBER') }} {{ saved.tabel }}</p>
                </div>
            </div>
        </div>

        <div class="profile-facts grid grid-cols-1 gap-6 min-[30rem]:grid-cols-2 xl:grid-cols-3 xl:gap-[50px]">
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
                    <div v-if="savedWorkLines.length" class="flex flex-col">
                        <p class="flex items-center gap-[6px] text-[15px] font-medium leading-[18px] text-primary"><img :src="assets.phone" width="17" height="17" alt="">{{ msg('BELVEB_PROFILE_PHONE') }}</p>
                        <div class="flex flex-col gap-1 pt-1">
                            <template v-for="(line, workLineIndex) in savedWorkLines" :key="'work-line-' + workLineIndex">
                                <a v-if="line.href" class="text-[15px] font-medium leading-[15px] text-foreground" :href="line.href">{{ line.text }}</a>
                                <p v-else class="text-[15px] font-medium leading-[15px] text-foreground">{{ line.text }}</p>
                            </template>
                        </div>
                    </div>
                    <div v-if="savedMobileLines.length || (canEdit && saved.hints.phone)" class="flex flex-col">
                        <p class="flex items-center gap-[6px] text-[15px] font-medium leading-[18px] text-primary"><img :src="assets.phone" width="17" height="17" alt="">{{ msg('BELVEB_PROFILE_MOBILE') }}</p>
                        <div v-if="savedMobileLines.length" class="flex flex-col gap-1 pt-1">
                            <template v-for="(line, mobLineIndex) in savedMobileLines" :key="'mob-line-' + mobLineIndex">
                                <a v-if="line.href" class="text-[15px] font-medium leading-[15px] text-foreground" :href="line.href">{{ line.text }}</a>
                                <p v-else class="text-[15px] font-medium leading-[15px] text-foreground">{{ line.text }}</p>
                            </template>
                        </div>
                        <p v-if="canEdit && saved.hints.phone" class="pt-1 text-caption">{{ msg('BELVEB_PROFILE_HINT_PHONE') }}</p>
                    </div>
                    <div v-if="saved.inner" class="flex flex-col">
                        <p class="flex items-center gap-[6px] text-[15px] font-medium leading-[18px] text-primary"><img :src="assets.phone" width="17" height="17" alt="">{{ msg('BELVEB_PROFILE_EXTENSION') }}</p>
                        <p class="pt-1 text-[15px] font-medium leading-[15px] text-foreground">{{ saved.inner }}</p>
                    </div>
                    <div v-if="showSavedBirthday" class="flex flex-col">
                        <p class="flex items-center gap-[6px] text-[15px] font-medium leading-[18px] text-primary"><img :src="assets.birthday" width="18" height="18" alt="">{{ msg('BELVEB_PROFILE_BIRTHDAY') }}</p>
                        <p class="pt-1 text-[15px] font-medium leading-[15px] text-foreground">{{ saved.birthday }}</p>
                    </div>
                </div>
                <div v-else class="flex flex-col gap-[15px]">
                    <div v-if="draft">
                        <label class="flex items-center gap-[6px] text-[15px] font-medium leading-[18px] text-primary" for="profile-email"><img :src="assets.mail" width="17" height="17" alt="">{{ msg('BELVEB_PROFILE_MAIL') }}</label>
                        <input id="profile-email" class="<?= $field ?>" :class="emailError ? '!border-[var(--color-toast-error)]' : ''" type="email" inputmode="email" autocomplete="email" maxlength="255" :value="draft.email" :aria-invalid="emailError ? 'true' : 'false'" @input="onEmail">
                        <p v-if="emailError" class="mt-1 text-[12px] leading-4 text-[var(--color-toast-error)]" role="alert">{{ msg('BELVEB_PROFILE_EMAIL_INVALID') }}</p>
                    </div>
                    <div>
                        <label class="flex items-center gap-[6px] text-[15px] font-medium leading-[18px] text-primary" for="profile-phone"><img :src="assets.phone" width="17" height="17" alt="">{{ msg('BELVEB_PROFILE_PHONE') }}</label>
                        <input id="profile-phone" class="<?= $field ?>" :class="phoneError ? '!border-[var(--color-toast-error)]' : ''" type="tel" inputmode="tel" autocomplete="tel" :value="draft.phone" :aria-invalid="phoneError ? 'true' : 'false'" @input="onPhone">
                        <p v-if="phoneError" class="mt-1 text-[12px] leading-4 text-[var(--color-toast-error)]" role="alert">{{ msg('BELVEB_PROFILE_PHONE_INVALID') }}</p>
                    </div>
                    <div v-if="draft && workPhonesReady && canEdit" class="flex flex-col gap-3">
                        <div v-for="(workExtra, workIndex) in draft.workPhones" :key="'work-extra-' + workIndex" class="flex flex-col gap-1">
                            <div class="flex items-center justify-between gap-2">
                                <label class="flex min-w-0 items-center gap-[6px] text-[15px] font-medium leading-[18px] text-primary" :for="'profile-work-extra-' + workIndex">
                                    <img :src="assets.phone" width="17" height="17" alt="">{{ msg('BELVEB_PROFILE_WORK_EXTRA') }}
                                </label>
                                <button type="button" class="shrink-0 text-[13px] font-medium text-primary" :aria-label="msg('BELVEB_PROFILE_WORK_EXTRA_REMOVE')" @click="removeWorkPhone(workIndex)">{{ msg('BELVEB_PROFILE_WORK_EXTRA_REMOVE') }}</button>
                            </div>
                            <input :id="'profile-work-extra-' + workIndex" class="<?= $field ?>" :class="workPhonesErrors[workIndex] ? '!border-[var(--color-toast-error)]' : ''" type="tel" inputmode="tel" autocomplete="tel" :value="workExtra" :aria-invalid="workPhonesErrors[workIndex] ? 'true' : 'false'" @input="onWorkPhone($event, workIndex)">
                            <p v-if="workPhonesErrors[workIndex]" class="text-[12px] leading-4 text-[var(--color-toast-error)]" role="alert">{{ msg('BELVEB_PROFILE_PHONE_INVALID') }}</p>
                        </div>
                        <div>
                            <button type="button" class="btn btn-ghost h-10" :disabled="!canAddWorkPhone" @click="addWorkPhone">{{ msg('BELVEB_PROFILE_WORK_EXTRA_ADD') }}</button>
                            <p v-if="!canAddWorkPhone && maxWorkPhones" class="mt-1 text-caption">{{ msg('BELVEB_PROFILE_WORK_EXTRA_LIMIT').replace('#LIMIT#', String(maxWorkPhones)) }}</p>
                        </div>
                    </div>
                    <div>
                        <label class="flex items-center gap-[6px] text-[15px] font-medium leading-[18px] text-primary" for="profile-mobile"><img :src="assets.phone" width="17" height="17" alt="">{{ msg('BELVEB_PROFILE_MOBILE') }}</label>
                        <input id="profile-mobile" class="<?= $field ?>" :class="mobileError ? '!border-[var(--color-toast-error)]' : ''" type="tel" inputmode="tel" autocomplete="tel" :value="draft.mobile" :disabled="!canEditMobile" :aria-invalid="mobileError ? 'true' : 'false'" @input="onMobile">
                        <p v-if="!draft && saved.hints.phone" class="mt-1 text-caption">{{ msg('BELVEB_PROFILE_HINT_PHONE') }}</p>
                        <p v-if="mobileError" class="mt-1 text-[12px] leading-4 text-[var(--color-toast-error)]" role="alert">{{ msg('BELVEB_PROFILE_PHONE_INVALID') }}</p>
                    </div>
                    <div v-if="draft && mobPhonesReady && canEditMobile" class="flex flex-col gap-3">
                        <div v-for="(mobExtra, mobIndex) in draft.mobPhones" :key="'mob-extra-' + mobIndex" class="flex flex-col gap-1">
                            <div class="flex items-center justify-between gap-2">
                                <label class="flex min-w-0 items-center gap-[6px] text-[15px] font-medium leading-[18px] text-primary" :for="'profile-mob-extra-' + mobIndex">
                                    <img :src="assets.phone" width="17" height="17" alt="">{{ msg('BELVEB_PROFILE_MOBILE_EXTRA') }}
                                </label>
                                <button type="button" class="shrink-0 text-[13px] font-medium text-primary" :aria-label="msg('BELVEB_PROFILE_MOBILE_EXTRA_REMOVE')" @click="removeMobPhone(mobIndex)">{{ msg('BELVEB_PROFILE_MOBILE_EXTRA_REMOVE') }}</button>
                            </div>
                            <input :id="'profile-mob-extra-' + mobIndex" class="<?= $field ?>" :class="mobPhonesErrors[mobIndex] ? '!border-[var(--color-toast-error)]' : ''" type="tel" inputmode="tel" autocomplete="tel" :value="mobExtra" :aria-invalid="mobPhonesErrors[mobIndex] ? 'true' : 'false'" @input="onMobPhone($event, mobIndex)">
                            <p v-if="mobPhonesErrors[mobIndex]" class="text-[12px] leading-4 text-[var(--color-toast-error)]" role="alert">{{ msg('BELVEB_PROFILE_PHONE_INVALID') }}</p>
                        </div>
                        <div>
                            <button type="button" class="btn btn-ghost h-10" :disabled="!canAddMobPhone" @click="addMobPhone">{{ msg('BELVEB_PROFILE_MOBILE_EXTRA_ADD') }}</button>
                            <p v-if="!canAddMobPhone && maxMobPhones" class="mt-1 text-caption">{{ msg('BELVEB_PROFILE_MOBILE_EXTRA_LIMIT').replace('#LIMIT#', String(maxMobPhones)) }}</p>
                        </div>
                    </div>
                    <div v-if="draft">
                        <label class="flex items-center gap-[6px] text-[15px] font-medium leading-[18px] text-primary" for="profile-inner-phone"><img :src="assets.phone" width="17" height="17" alt="">{{ msg('BELVEB_PROFILE_EXTENSION') }}</label>
                        <input id="profile-inner-phone" class="<?= $field ?>" :class="innerPhoneError ? '!border-[var(--color-toast-error)]' : ''" type="text" inputmode="numeric" pattern="[0-9]*" autocomplete="off" maxlength="40" :value="draft.inner" :aria-invalid="innerPhoneError ? 'true' : 'false'" @input="onInnerPhone">
                        <p v-if="innerPhoneError" class="mt-1 text-[12px] leading-4 text-[var(--color-toast-error)]" role="alert">{{ msg('BELVEB_PROFILE_INNER_INVALID') }}</p>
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
                    <div v-if="saved.department">
                        <p class="flex items-center gap-[6px] text-[15px] font-medium leading-[18px] text-primary"><img :src="assets.org" width="17" height="17" alt="">{{ msg('BELVEB_PROFILE_DEPARTMENT') }}</p>
                        <p class="pt-1 text-[15px] font-medium leading-[15px] text-foreground">{{ saved.department }}</p>
                    </div>
                    <div v-if="saved.position">
                        <p class="flex items-center gap-[6px] text-[15px] font-medium leading-[18px] text-primary"><img :src="assets.briefcase" width="17" height="17" alt="">{{ msg('BELVEB_PROFILE_POSITION') }}</p>
                        <p class="pt-1 text-[15px] font-medium leading-[15px] text-foreground">{{ saved.position }}</p>
                    </div>
                    <div v-if="!editing && saved.address" data-testid="profile-office-view">
                        <p class="flex items-center gap-[6px] text-[15px] font-medium leading-[18px] text-primary"><img :src="assets.office" width="17" height="17" alt="">{{ msg('BELVEB_PROFILE_OFFICE') }}</p>
                        <p class="pt-1 text-[15px] font-medium leading-[15px] text-foreground" data-testid="profile-office-value">{{ saved.address }}</p>
                    </div>
                    <div v-if="editing && draft">
                        <label class="flex items-center gap-[6px] text-[15px] font-medium leading-[18px] text-primary" for="profile-office"><img :src="assets.office" width="17" height="17" alt="">{{ msg('BELVEB_PROFILE_OFFICE') }}</label>
                        <input id="profile-office" class="<?= $field ?>" :class="officeError ? '!border-[var(--color-toast-error)]' : ''" type="text" autocomplete="organization" :value="draft.address" :aria-invalid="officeError ? 'true' : 'false'" @input="onOffice">
                        <p v-if="officeError" class="mt-1 text-[12px] leading-4 text-[var(--color-toast-error)]" role="alert">{{ msg('BELVEB_PROFILE_OFFICE_INVALID') }}</p>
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
                <div class="relative flex items-start gap-5">
                    <belveb-avatar :view="saved.manager.avatar" :size="60"></belveb-avatar>
                    <div class="min-w-0">
                        <a v-if="saved.manager.profileUrl && saved.manager.name" class="text-[18px] font-bold leading-[22px] text-foreground underline-offset-2 hover:underline" :href="saved.manager.profileUrl">{{ saved.manager.name }}</a>
                        <p v-else-if="saved.manager.name" class="text-[18px] font-bold leading-[22px] text-foreground">{{ saved.manager.name }}</p>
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
                </div>
            </div>
        </div>

    </section>

    <div v-if="editing" class="profile-edit-notes">
        <section class="profile-edit-notes__card">
            <h2 class="text-heading">{{ msg('BELVEB_PROFILE_VIS_TITLE') }}</h2>
            <p class="profile-edit-notes__lead text-body text-muted">
                {{ msg('BELVEB_PROFILE_VIS_LEAD_BEFORE') }}<a class="text-primary font-bold no-underline" href="#" @click.prevent>{{ msg('BELVEB_PROFILE_VIS_LEAD_LINK') }}</a>{{ msg('BELVEB_PROFILE_VIS_LEAD_AFTER') }}
            </p>
            <div v-for="item in consentItems" :key="item.id" class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-[15px] font-medium leading-5 text-heading" :id="'profile-vis-' + item.role">
                        <template v-if="item.url && item.link">{{ item.before }}<a class="text-primary underline" :href="item.url" target="_blank" rel="noopener noreferrer">{{ item.link }}</a>{{ item.after }}</template>
                        <template v-else>{{ item.before }}{{ item.link }}{{ item.after }}</template>
                    </p>
                    <p v-if="consentRevoked(item)" class="mt-1 text-caption text-muted">{{ msg('BELVEB_PROFILE_CONSENT_REVOKED') }}</p>
                </div>
                <div class="flex items-center gap-2">
                    <input type="checkbox" class="sr-only" tabindex="-1" :data-consent="item.role" v-model="draft.pv[item.role]">
                    <button type="button" class="relative h-6 w-11 shrink-0 rounded-full" :class="draft && draft.pv[item.role] ? 'bg-accent' : 'bg-border'" role="switch" :aria-checked="draft && draft.pv[item.role] ? 'true' : 'false'" :aria-labelledby="'profile-vis-' + item.role" @click="toggleVis(item.role)">
                        <span class="absolute top-0.5 size-5 rounded-full bg-white" :class="draft && draft.pv[item.role] ? 'right-0.5' : 'left-0.5'"></span>
                    </button>
                </div>
            </div>
            <p class="profile-edit-notes__lead text-body text-muted">{{ msg('BELVEB_PROFILE_VIS_SWITCH_ON') }}</p>
            <p class="profile-edit-notes__lead text-body text-muted">{{ msg('BELVEB_PROFILE_VIS_SWITCH_OFF') }}</p>
        </section>
        <section class="profile-edit-notes__card profile-edit-notes__info">
            <h2 class="text-heading">{{ msg('BELVEB_PROFILE_WHAT_TITLE') }}</h2>
            <p class="text-[15px] font-medium text-heading">{{ msg('BELVEB_PROFILE_WHAT_SELF') }}</p>
            <ul class="flex flex-col gap-2 text-body text-foreground">
                <li>{{ msg('BELVEB_PROFILE_WHAT_PHOTO') }}</li>
                <li>{{ msg('BELVEB_PROFILE_WHAT_PHONE') }}</li>
                <li>{{ msg('BELVEB_PROFILE_WHAT_PERSONAL_PHONE') }}</li>
                <li>{{ msg('BELVEB_PROFILE_WHAT_INTERNAL_PHONE') }}</li>
                <li>{{ msg('BELVEB_PROFILE_WHAT_MAIL') }}</li>
                <li>{{ msg('BELVEB_PROFILE_WHAT_OFFICE') }}</li>
                <li>{{ msg('BELVEB_PROFILE_WHAT_SICK') }}</li>
            </ul>
        </section>
    </div>

    <section v-if="editing" data-testid="profile-absences-section" :data-absences-ready="absencesLoaded ? 'true' : 'false'" class="rounded-[16px] border border-[#e7e7f0] bg-white px-4 py-6 xl:px-8" aria-labelledby="profile-absences">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h2 id="profile-absences" class="text-[20px] font-bold leading-7 text-heading">{{ msg('BELVEB_PROFILE_ABS_TITLE') }}</h2>
                <p class="mt-1 text-body text-muted">{{ msg('BELVEB_PROFILE_ABS_LEAD') }}</p>
            </div>
            <button type="button" class="btn btn-primary-sm" @click="openAbsence">{{ msg('BELVEB_PROFILE_ABS_ADD') }}</button>
        </div>
        <form v-if="absOpen" data-testid="profile-absence-form" class="mt-4 grid gap-3 rounded-[12px] border border-border bg-canvas p-4" @submit.prevent="storeAbsence">
            <h3 class="text-[18px] font-medium leading-[22px] text-heading">{{ absForm.id ? msg('BELVEB_PROFILE_ABS_EDIT_TITLE') : msg('BELVEB_PROFILE_ABS_NEW') }}</h3>
            <div>
                <p class="text-[15px] font-medium leading-[18px] text-primary">{{ msg('BELVEB_PROFILE_ABS_TYPE') }}</p>
                <div class="mt-2 flex flex-wrap gap-2" role="group" :aria-label="msg('BELVEB_PROFILE_ABS_TYPE')">
                    <button
                        v-for="opt in absManualTypes"
                        :key="opt.id"
                        type="button"
                        class="btn h-10 gap-2"
                        :class="absForm.type === opt.id ? 'btn-primary-sm' : 'btn-ghost'"
                        :aria-pressed="absForm.type === opt.id"
                        @click="setAbsType(opt.id)"
                    >
                        <span class="inline-flex" v-html="icon(opt.icon)"></span>{{ msg(opt.labelKey) }}
                    </button>
                    <button type="button" class="btn btn-ghost gap-2" @click="openLock($event, 'BELVEB_PROFILE_LOCK_VACATION_ABS')">
                        <span class="inline-flex" v-html="icon('sun')"></span>{{ msg('BELVEB_PROFILE_ABS_VACATION') }}<span class="inline-flex" v-html="lockSvg"></span>
                    </button>
                </div>
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <label class="booking-date relative text-[15px] font-medium leading-[18px] text-primary" for="profile-abs-start">{{ msg('BELVEB_PROFILE_ABS_START') }}
                    <input id="profile-abs-start" ref="absStart" class="<?= $field ?> cursor-pointer" type="text" readonly autocomplete="off" placeholder="дд.мм.гггг">
                </label>
                <label class="booking-date relative text-[15px] font-medium leading-[18px] text-primary" for="profile-abs-end">{{ msg('BELVEB_PROFILE_ABS_END') }}
                    <input id="profile-abs-end" ref="absEnd" class="<?= $field ?> cursor-pointer" type="text" readonly autocomplete="off" placeholder="дд.мм.гггг">
                </label>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-body text-muted">{{ msg('BELVEB_PROFILE_ABS_DAYS') }}</span>
                <button v-for="chip in [3, 5, 7, 14]" :key="chip" type="button" class="btn h-10" :class="daysMatch(chip) ? 'btn-primary-sm' : 'btn-ghost'" @click="setDays(chip)">{{ msg('BELVEB_PROFILE_ABS_D' + chip) }}</button>
            </div>
            <p v-if="absSummary" class="text-body text-foreground" aria-live="polite">{{ absSummary }}</p>
            <p v-if="absForm.legacyOpen && !absForm.end" class="text-body text-muted">{{ msg('BELVEB_PROFILE_ABS_LEGACY_OPEN') }}</p>
            <label v-if="absForm.type === 'sick'" class="text-[15px] font-medium leading-[18px] text-primary" for="profile-abs-num">{{ msg('BELVEB_PROFILE_ABS_NUM') }} <span class="font-normal text-muted">{{ msg('BELVEB_PROFILE_HR_OPTIONAL') }}</span>
                <input id="profile-abs-num" class="<?= $field ?>" type="text" maxlength="20" v-model="absForm.num" :placeholder="msg('BELVEB_PROFILE_ABS_NUM_PH')" autocomplete="off">
            </label>
            <p v-if="absError" class="text-[12px] leading-4 text-[var(--color-toast-error)]" role="alert">{{ absError }}</p>
            <div class="flex flex-wrap gap-3">
                <button type="submit" class="btn btn-primary-sm h-10" :disabled="absBusy">{{ absForm.id ? msg('BELVEB_PROFILE_ABS_SAVE') : msg('BELVEB_PROFILE_ABS_SUBMIT') }}</button>
                <button type="button" class="btn btn-ghost" @click="cancelAbsence">{{ msg('BELVEB_PROFILE_CANCEL') }}</button>
            </div>
        </form>
        <ul v-if="absences.length" class="mt-4 flex flex-col gap-3">
            <li v-for="item in absences" :key="item.id" class="flex flex-col gap-3 rounded-[12px] border px-4 py-3 sm:flex-row sm:items-center sm:justify-between" :class="item.status === 'now' ? 'border-primary bg-tint' : 'border-border bg-white'">
                <div class="flex min-w-0 gap-3">
                    <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-[10px] bg-tint text-primary" v-html="icon(absenceIcon(item))"></span>
                    <div class="min-w-0">
                        <p class="flex flex-wrap items-center gap-2 text-body text-foreground">
                            <b class="font-medium">{{ item.typeLabel }}</b>
                            <span class="rounded-[5px] bg-canvas px-2 py-0.5 text-[12px] leading-4 text-muted">{{ item.statusLabel }}</span>
                            <span v-if="item.source === 'hr'" class="rounded-[5px] bg-canvas px-2 py-0.5 text-[12px] leading-4 text-muted">{{ msg('BELVEB_PROFILE_ABS_HR') }}</span>
                        </p>
                        <p class="text-body text-muted">{{ absenceLine(item) }}</p>
                        <p v-if="item.substitute || item.num" class="text-caption">
                            <template v-if="item.substitute">{{ subLine(item.substitute.name) }}</template>
                            <template v-if="item.substitute && item.num"> · </template>
                            <template v-if="item.num">{{ numLine(item.num) }}</template>
                        </p>
                    </div>
                </div>
                <div class="flex shrink-0 flex-wrap gap-2">
                    <template v-if="item.canDelete">
                        <button v-if="item.canReturn" type="button" class="btn btn-ghost" :disabled="absBusy" @click="markReturned(item)">{{ msg('BELVEB_PROFILE_ABS_RETURN') }}</button>
                        <button v-if="item.canEdit" type="button" class="btn btn-ghost" :disabled="absBusy" @click="editAbsence(item)">{{ msg('BELVEB_PROFILE_ABS_EDIT') }}</button>
                        <button type="button" class="btn btn-ghost" :disabled="absBusy" @click="dropAbsence(item)">{{ msg('BELVEB_PROFILE_ABS_DELETE') }}</button>
                    </template>
                    <button v-else type="button" class="btn btn-ghost gap-2" @click="openLock($event, 'BELVEB_PROFILE_ABS_LOCK_HINT', '')"><span class="inline-flex" v-html="lockSvg"></span>{{ msg('BELVEB_PROFILE_ABS_LOCKED') }}</button>
                </div>
            </li>
        </ul>
        <p v-else class="mt-4 text-body text-muted">{{ msg('BELVEB_PROFILE_ABS_EMPTY') }}</p>
    </section>

    <section class="profile-duties rounded-[16px] border border-[#e7e7f0] bg-white shadow-[0_1px_1px_rgba(0,0,0,0.05)]" aria-labelledby="profile-duties" data-profile-duties>
        <div class="flex flex-col gap-[19px]">
            <div class="flex flex-col items-start gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex min-w-0 items-center gap-3">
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
                <button v-if="saved.instruction" type="button" class="inline-flex h-10 w-fit shrink-0 items-center gap-1 rounded-[10px] bg-[#6366f1] px-3 text-[15px] font-medium leading-4 text-white hover:bg-[#4f46e5]" data-profile-instruction-open @click="pop = null; modal = 'instruction'">
                    <img :src="assets.instruction" width="18" height="18" alt="">
                    {{ msg('BELVEB_PROFILE_INSTRUCTION') }}
                </button>
            </div>
            <p v-if="saved.instructionMissing" data-duties-state="missing" class="rounded-[12px] bg-[#f9fafb] p-3 text-[15px] leading-[18px] text-[#4b5563]">{{ msg('BELVEB_PROFILE_DUTIES_MISSING') }}</p>
            <p v-else-if="!saved.instruction || (!saved.instruction.text && !saved.instruction.html)" data-duties-state="empty" class="rounded-[12px] bg-[#f9fafb] p-3 text-[15px] leading-[18px] text-[#4b5563]">{{ msg('BELVEB_PROFILE_DUTIES_EMPTY') }}</p>
            <p v-else-if="saved.instruction.text" data-duties-state="filled" class="whitespace-pre-line rounded-[12px] bg-[#f9fafb] p-3 text-[15px] leading-[18px] text-[#4b5563]">{{ saved.instruction.text }}</p>
        </div>
    </section>

    <div v-if="pop" ref="lockTip" class="dish-info-tip profile-lock-tip is-open" :style="{top: pop.top + 'px', left: pop.left + 'px'}" role="tooltip" @click.stop>
        <p class="font-medium">{{ msg('BELVEB_PROFILE_LOCK_READ') }}</p>
        <p class="mt-1">{{ pop.text }}</p>
    </div>

    <ui-modal v-if="payload.modal && modal === 'instruction' && saved.instruction" panel-class="w-full max-w-[1280px]" labelled-by="profile-instruction-title" initial-focus="#profile-instruction-close" @close="modal = ''">
        <div class="flex max-h-[calc(100vh-2rem)] w-full flex-col overflow-y-auto rounded-[16px] bg-white p-10">
            <h2 id="profile-instruction-title" class="sr-only">{{ saved.instruction.name }}</h2>
            <div v-if="instructionTiles.length" class="grid grid-cols-4 gap-[23px]">
                <div v-for="tile in instructionTiles" :key="tile.label" class="min-h-[91px] rounded-[10px] bg-tint px-5 py-4">
                    <p class="text-[15px] leading-5 text-muted">{{ msg(tile.label) }}</p>
                    <p class="mt-2 text-[18px] font-medium leading-[22px] text-[#1f2836]">{{ tile.value }}</p>
                </div>
            </div>
            <div v-if="saved.instruction.html" class="job-instruction belveb-editor mt-9" v-html="saved.instruction.html"></div>
            <div class="mt-9 flex flex-wrap justify-end gap-3 border-t border-border pt-6">
                <button id="profile-instruction-close" type="button" class="btn btn-ghost" @click="modal = ''">{{ msg('BELVEB_PROFILE_INSTRUCTION_CLOSE') }}</button>
                <a v-if="saved.instruction.hasFile" class="btn btn-primary gap-2" :href="instructionFileHref" target="_blank" rel="noopener noreferrer">
                    <img :src="assets.download" width="13" height="13" alt="">
                    {{ msg('BELVEB_PROFILE_INSTRUCTION_DOWNLOAD') }}
                </a>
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
                <button type="button" class="btn btn-ghost h-[45px] text-[20px] leading-5 tracking-[-0.8px]" @click="modal = ''">{{ msg('BELVEB_PROFILE_CANCEL') }}</button>
                <button type="button" class="btn btn-primary" @click="applyPhoto">{{ msg('BELVEB_PROFILE_APPLY') }}</button>
            </div>
        </div>
    </ui-modal>

    <ui-modal v-if="payload.modal && modal === 'cover'" panel-class="w-full max-w-[672px]" labelled-by="profile-cover-title" :initial-focus="coverThemes.length ? '#profile-cover-theme-0' : '#profile-cover-file'" @close="closeCover">
        <div class="w-full rounded-[16px] bg-white p-6">
            <div class="flex items-start justify-between gap-3 border-b border-border pb-4">
                <h2 id="profile-cover-title" class="text-[20px] font-medium leading-7 text-heading">{{ msg('BELVEB_PROFILE_COVER_TITLE') }}</h2>
                <button type="button" class="icon-button shrink-0 bg-tint" :aria-label="msg('BELVEB_PROFILE_CANCEL')" @click="closeCover">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"></path></svg>
                </button>
            </div>
            <p class="mt-4 text-caption text-muted">{{ msg('BELVEB_PROFILE_COVER_PREVIEW') }}</p>
            <div class="relative mt-2 h-[132px] overflow-hidden rounded-[12px] bg-[#333740]">
                <img v-if="coverPreview.url && !coverPreview.css" class="absolute inset-0 h-full w-full object-cover" :class="coverPreview.kind === 'default' ? 'profile-cover' : ''" :style="coverPreview.kind === 'default' ? null : {objectPosition: 'center'}" :src="coverPreview.url" alt="">
                <div v-else-if="coverPreview.css" class="absolute inset-0" :style="{backgroundImage: coverPreview.css}"></div>
                <div class="absolute inset-0" :style="{background: 'rgba(16,17,49,' + (coverModal.dim / 100) + ')'}"></div>
                <div class="relative z-[1] flex h-full items-center gap-3 px-4">
                    <belveb-avatar ring :view="profileAvatar" :size="48"></belveb-avatar>
                    <span class="min-w-0">
                        <span class="block truncate text-[16px] font-medium leading-5 text-white">{{ saved.name }}</span>
                        <span v-if="saved.position" class="mt-1 block truncate text-[14px] leading-4 text-white/80">{{ saved.position }}</span>
                    </span>
                </div>
            </div>
            <div v-if="coverThemes.length" class="mt-4">
                <p class="text-caption text-muted">{{ msg('BELVEB_PROFILE_COVER_THEMES') }}</p>
                <div class="mt-2 grid grid-cols-3 gap-2" role="radiogroup" :aria-label="msg('BELVEB_PROFILE_COVER_THEMES')">
                    <button v-for="(theme, index) in coverThemes" :key="theme.code" :id="index === 0 ? 'profile-cover-theme-0' : null" type="button" class="relative cursor-pointer text-center" role="radio" :aria-checked="themePicked(theme) ? 'true' : 'false'" @click="pickTheme(theme)">
                        <span class="block h-16 overflow-hidden rounded-[12px]" :class="themePicked(theme) ? 'border-2 border-primary' : ''" :style="themeStyle(theme)"></span>
                        <span class="mt-1 block text-[12px] leading-4 text-foreground">{{ theme.name }}</span>
                        <span v-if="themePicked(theme)" class="absolute top-1 right-1 inline-flex size-5 items-center justify-center rounded-full bg-primary text-white">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="M5 12l5 5L20 7"></path></svg>
                        </span>
                    </button>
                </div>
            </div>
            <div class="mt-4">
                <p class="text-caption text-muted">{{ msg('BELVEB_PROFILE_COVER_OWN') }}</p>
                <label id="profile-cover-file" class="mt-2 flex cursor-pointer flex-col items-center gap-1 rounded-[12px] border border-dashed px-4 py-5 text-center" :class="ownPicked ? 'border-primary' : 'border-border'">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="text-primary" aria-hidden="true"><path d="M12 16V6M8 9l4-4 4 4"></path><path d="M5 18h14"></path></svg>
                    <span class="text-[15px] font-medium text-heading">{{ ownPicked && coverModal.fileName ? coverModal.fileName : msg('BELVEB_PROFILE_COVER_UPLOAD') }}</span>
                    <span v-if="ownPicked" class="text-[14px] font-medium text-primary">{{ msg('BELVEB_PROFILE_COVER_REPLACE') }}</span>
                    <span v-else class="text-[12px] leading-4 text-muted">{{ msg('BELVEB_PROFILE_COVER_HINT') }}</span>
                    <input class="sr-only" type="file" accept="image/jpeg,image/png,image/webp" @change="onCoverFile">
                </label>
            </div>
            <div class="mt-4">
                <div class="flex items-center justify-between gap-3">
                    <p id="profile-cover-dim" class="text-[15px] font-medium text-heading">{{ msg('BELVEB_PROFILE_COVER_DIM') }}</p>
                    <p class="text-[15px] text-muted">{{ coverModal.dim }}%</p>
                </div>
                <input class="cover-range mt-3" type="range" min="0" max="80" step="5" :value="coverModal.dim" :style="{'--cover-fill': (coverModal.dim / 80 * 100) + '%'}" aria-labelledby="profile-cover-dim" :aria-valuetext="coverModal.dim + '%'" @input="coverModal.dim = Number($event.target.value); coverModal.error = ''">
            </div>
            <p v-if="coverModal.error" class="mt-2 text-[12px] leading-4 text-[var(--color-toast-error)]" role="alert">{{ coverModal.error }}</p>
            <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
                <button type="button" class="text-[15px] font-medium text-muted" @click="resetCover">{{ msg('BELVEB_PROFILE_COVER_RESET') }}</button>
                <div class="flex flex-wrap gap-3">
                    <button type="button" class="btn btn-ghost h-[45px] text-[20px] leading-5 tracking-[-0.8px]" @click="closeCover">{{ msg('BELVEB_PROFILE_CANCEL') }}</button>
                    <button type="button" class="btn btn-primary" :disabled="coverModal.busy" @click="saveCover">{{ msg('BELVEB_PROFILE_COVER_SAVE') }}</button>
                </div>
            </div>
        </div>
    </ui-modal>

    <ui-modal v-if="payload.modal && modal === 'consentWithdraw'" panel-class="w-full max-w-[520px]" labelled-by="profile-consent-withdraw-title" initial-focus="#profile-consent-withdraw-cancel" @close="cancelConsentWithdraw">
        <div class="profile-consent-withdraw w-full rounded-[16px] bg-white p-6">
            <h2 id="profile-consent-withdraw-title" class="text-[20px] font-bold leading-7 text-heading">{{ msg('BELVEB_PROFILE_CONSENT_WITHDRAW_TITLE') }}</h2>
            <p class="profile-edit-notes__lead mt-2 text-body text-muted">{{ msg('BELVEB_PROFILE_CONSENT_WITHDRAW_TEXT') }}</p>
            <a class="profile-consent-withdraw__terms mt-3 inline-flex items-center gap-1.5 text-body font-medium text-primary" href="#" @click.prevent>
                <span class="inline-flex shrink-0" aria-hidden="true" v-html="consentWithdrawTermsIcon"></span>
                {{ msg('BELVEB_PROFILE_CONSENT_WITHDRAW_TERMS') }}
            </a>
            <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:items-stretch">
                <button
                    id="profile-consent-withdraw-cancel"
                    type="button"
                    class="btn btn-ghost h-auto min-h-[45px] min-w-0 flex-1 basis-0 break-words whitespace-normal px-2 py-2 text-center text-button-lg max-[420px]:text-button"
                    :disabled="consentWithdrawBusy"
                    @click="cancelConsentWithdraw"
                >{{ msg('BELVEB_PROFILE_CONSENT_WITHDRAW_CANCEL') }}</button>
                <button
                    type="button"
                    class="btn btn-primary h-auto min-h-[45px] min-w-0 flex-1 basis-0 break-words whitespace-normal px-2 py-2 text-center max-[420px]:text-button"
                    :disabled="consentWithdrawBusy"
                    @click="confirmConsentWithdraw"
                >{{ msg('BELVEB_PROFILE_CONSENT_WITHDRAW_CONFIRM') }}</button>
            </div>
        </div>
    </ui-modal>

    <ui-modal v-if="payload.modal && modal === 'discard'" panel-class="w-full max-w-[448px]" labelled-by="profile-discard-title" initial-focus="#profile-discard-keep" @close="modal = ''">
        <div class="w-full rounded-[16px] bg-white p-6">
            <h2 id="profile-discard-title" class="text-[20px] font-medium leading-7 text-heading">{{ msg('BELVEB_PROFILE_DISCARD_TITLE') }}</h2>
            <p class="mt-2 text-body text-muted">{{ msg('BELVEB_PROFILE_DISCARD_TEXT') }}</p>
            <div class="mt-6 flex items-stretch gap-3">
                <button id="profile-discard-keep" type="button" class="btn btn-ghost h-auto min-h-[45px] min-w-0 flex-1 basis-0 break-words whitespace-normal px-2 py-2 text-center text-button-lg max-[420px]:text-button" @click="modal = ''">{{ msg('BELVEB_PROFILE_DISCARD_KEEP') }}</button>
                <button type="button" class="btn btn-primary h-auto min-h-[45px] min-w-0 flex-1 basis-0 break-words whitespace-normal px-2 py-2 text-center max-[420px]:text-button" @click="confirmDiscard">{{ msg('BELVEB_PROFILE_DISCARD_OK') }}</button>
            </div>
        </div>
    </ui-modal>
</div>
</template>
<script>
(function () {
    var LOCK_SVG = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"></rect><path d="M8 11V8a4 4 0 018 0v3"></path></svg>';
    var CONSENT_WITHDRAW_TERMS_ICON = '<svg width="12" height="12" viewBox="0 0 12 12" fill="none" aria-hidden="true"><rect x="1" y="1" width="7" height="9" rx="1" fill="currentColor" opacity="0.35"></rect><rect x="4" y="2" width="7" height="9" rx="1" fill="currentColor"></rect></svg>';
    var ABS_ICONS = {
        thermo: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M14 14.76V4.5a2.5 2.5 0 00-5 0v10.26a4.5 4.5 0 105 0z"></path></svg>',
        sun: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="4"></circle><path d="M12 3v2M12 19v2M3 12h2M19 12h2M5.6 5.6l1.4 1.4M17 17l1.4 1.4M18.4 5.6L17 7M7 17l-1.4 1.4"></path></svg>',
        brief: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="7" width="18" height="13" rx="2"></rect><path d="M8 7V5a2 2 0 012-2h4a2 2 0 012 2v2M3 13h18"></path></svg>',
        study: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 19.5A2.5 2.5 0 016.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 004 19.5v-15A2.5 2.5 0 016.5 2z"></path></svg>',
        info: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 11v6M12 8h.01"></path></svg>',
        chevron: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M6 9l6 6 6-6"></path></svg>',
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

    function mobPhoneOk(value, savedList) {
        var text = String(value || '').trim();
        if (!text) {
            return true;
        }
        if (mobPhoneMatchesSaved(text, savedList)) {
            return true;
        }

        return phoneDigits(text).length === 9;
    }

    var innerPhoneMaxLength = 40;
    var officeMaxLength = 255;

    function officeCodePoints(str) {
        return Array.from(String(str || ''));
    }

    function officeCodePointLength(str) {
        return officeCodePoints(str).length;
    }

    function officeTrimToMax(str) {
        return officeCodePoints(str).slice(0, officeMaxLength).join('');
    }

    function officeOk(value, stored) {
        var text = String(value || '').trim();
        if (!text) {
            return true;
        }
        if (text === String(stored || '').trim()) {
            return true;
        }

        return officeCodePointLength(text) <= officeMaxLength;
    }

    function innerPhoneOk(value, stored) {
        var text = String(value || '').trim();
        if (!text) {
            return true;
        }
        if (text === String(stored || '').trim()) {
            return true;
        }
        if (text.length > innerPhoneMaxLength) {
            return false;
        }

        return /^\d+$/.test(text);
    }

    function emailOk(value, stored) {
        var text = String(value || '').trim();
        if (!text) {
            return true;
        }
        if (text.toLowerCase() === String(stored || '').trim().toLowerCase()) {
            return true;
        }
        if (text.length > 255) {
            return false;
        }

        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(text);
    }

    function mobPhonesComparable(list) {
        if (!Array.isArray(list)) {
            return [];
        }
        return list.map(function (item) {
            return String(item || '').trim();
        }).filter(function (item) {
            return item !== '';
        });
    }

    function mobPhonesEqual(left, right) {
        var a = mobPhonesComparable(left);
        var b = mobPhonesComparable(right);
        if (a.length !== b.length) {
            return false;
        }
        return a.every(function (item, index) {
            return item === b[index];
        });
    }

    function mobPhoneDigitsKey(value) {
        var digits = phoneDigits(String(value || ''));
        if (digits.length === 9) {
            return digits;
        }

        return '';
    }

    function mobPhoneMatchesSaved(text, savedList) {
        var trimmed = String(text || '').trim();
        if (!trimmed || !Array.isArray(savedList)) {
            return false;
        }
        if (savedList.indexOf(trimmed) >= 0) {
            return true;
        }
        var key = mobPhoneDigitsKey(trimmed);
        if (!key) {
            return false;
        }

        return savedList.some(function (item) {
            return mobPhoneDigitsKey(item) === key;
        });
    }

    function mobPhonesBaseline(saved) {
        if (!saved || typeof saved !== 'object') {
            return [];
        }
        var stored = mobPhonesComparable(saved.mobPhonesStored);
        if (stored.length) {
            return stored;
        }

        return mobPhonesComparable(saved.mobPhones);
    }

    function workPhonesComparable(list) {
        if (!Array.isArray(list)) {
            return [];
        }

        return list.map(function (item) {
            return String(item || '').trim();
        });
    }

    function workPhonesEqual(left, right) {
        var a = workPhonesComparable(left);
        var b = workPhonesComparable(right);
        if (a.length !== b.length) {
            return false;
        }
        for (var i = 0; i < a.length; i++) {
            if (a[i] !== b[i]) {
                return false;
            }
        }

        return true;
    }

    function workPhoneMatchesSaved(text, savedList) {
        var trimmed = String(text || '').trim();
        if (!trimmed || !Array.isArray(savedList)) {
            return false;
        }
        var key = mobPhoneDigitsKey(trimmed);
        if (!key) {
            return savedList.some(function (item) {
                return String(item || '').trim() === trimmed;
            });
        }

        return savedList.some(function (item) {
            return mobPhoneDigitsKey(item) === key;
        });
    }

    function workPhoneOk(value, savedList) {
        var text = String(value || '').trim();
        if (!text) {
            return true;
        }
        if (workPhoneMatchesSaved(text, savedList)) {
            return true;
        }

        return phoneDigits(text).length === 9;
    }

    function workPhonesBaseline(saved) {
        if (!saved || typeof saved !== 'object') {
            return [];
        }
        var stored = workPhonesComparable(saved.workPhonesStored);
        if (stored.length) {
            return stored;
        }

        return workPhonesComparable(saved.workPhones);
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

    function cloneConsents(raw) {
        var checked = {};
        var source = raw && raw.checked ? raw.checked : {};
        if (Array.isArray(source)) {
            source.forEach(function (id) {
                checked[id] = true;
            });
        } else if (source && typeof source === 'object') {
            Object.keys(source).forEach(function (key) {
                if (source[key] === true) {
                    checked[key] = true;
                }
            });
        }

        return {
            checked: checked,
            codes: raw && raw.codes && typeof raw.codes === 'object' ? Object.assign({}, raw.codes) : {},
            items: Array.isArray(raw && raw.items) ? raw.items.slice() : [],
            revoked: raw && raw.revoked && typeof raw.revoked === 'object' ? Object.assign({}, raw.revoked) : {},
        };
    }

    function copyPv(pv) {
        var out = {};
        if (!pv || typeof pv !== 'object') {
            return out;
        }
        Object.keys(pv).forEach(function (key) {
            out[key] = !!pv[key];
        });

        return out;
    }

    function pvFromConsents(consents) {
        var codes = (consents && consents.codes) || {};
        var checked = (consents && consents.checked) || {};
        var pv = {};
        Object.keys(codes).forEach(function (role) {
            var id = parseInt(codes[role], 10);
            pv[role] = id > 0 && checked[id] === true;
        });

        return pv;
    }

    function consentsFromPv(pv, codes) {
        var checked = {};
        Object.keys(codes).forEach(function (role) {
            if (!pv[role]) {
                return;
            }
            var id = parseInt(codes[role], 10);
            if (id > 0) {
                checked[id] = true;
            }
        });

        return {checked: checked};
    }

    function instructionCard(raw) {
        if (!raw || typeof raw !== 'object') {
            return null;
        }

        return {
            name: raw.NAME || '',
            text: raw.TEXT || '',
            html: raw.HTML || '',
            version: raw.VERSION || '',
            approved: raw.APPROVED || '',
            approvedBy: raw.APPROVED_BY || '',
            acknowledged: raw.ACKNOWLEDGED || '',
            hasFile: !!(raw.HAS_FILE || raw.FILE),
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
            avatar: card.AVATAR || {},
            email: card.EMAIL || '',
            phone: card.PHONE || '',
            phoneStored: card.PHONE_STORED || card.PHONE || '',
            phoneHref: card.PHONE_HREF || '',
            workPhones: Array.isArray(card.WORK_PHONES) ? card.WORK_PHONES.slice() : [],
            workPhonesStored: Array.isArray(card.WORK_PHONES_STORED) ? card.WORK_PHONES_STORED.slice() : [],
            workPhonesHrefs: Array.isArray(card.WORK_PHONES_HREFS) ? card.WORK_PHONES_HREFS.slice() : [],
            mobile: card.MOBILE || '',
            mobileStored: card.MOBILE_STORED || card.MOBILE || '',
            mobileHref: card.MOBILE_HREF || '',
            mobPhones: Array.isArray(card.MOB_PHONES) ? card.MOB_PHONES.slice() : [],
            mobPhonesStored: Array.isArray(card.MOB_PHONES_STORED) ? card.MOB_PHONES_STORED.slice() : [],
            mobPhonesHrefs: Array.isArray(card.MOB_PHONES_HREFS) ? card.MOB_PHONES_HREFS.slice() : [],
            inner: card.INNER_PHONE || '',
            department: card.DEPARTMENT || '',
            address: card.ADDRESS || '',
            dutiesEmpty: !!card.DUTIES_EMPTY,
            instructionMissing: !!card.INSTRUCTION_MISSING,
            instruction: instructionCard(card.INSTRUCTION),
            birthday: card.BIRTHDAY || '',
            manager: manager ? {
                id: manager.ID || 0,
                name: manager.NAME || '',
                position: manager.POSITION || '',
                photo: manager.PHOTO || '',
                avatar: manager.AVATAR || {},
                email: manager.EMAIL || '',
                phone: manager.PHONE || '',
                phoneHref: manager.PHONE_HREF || '',
                profileUrl: manager.PROFILE_URL || '',
            } : null,
            cover: coverCard(card.COVER),
            consents: cloneConsents(card.CONSENTS || {}),
            pv: pvFromConsents(cloneConsents(card.CONSENTS || {})),
            hints: {
                avatar: !!(card.COLLEAGUE_HINTS && card.COLLEAGUE_HINTS.avatar),
                phone: !!(card.COLLEAGUE_HINTS && card.COLLEAGUE_HINTS.phone),
            },
            absence: absenceCard(card.ABSENCE),
        };
    }

    function absenceCard(raw) {
        if (!raw || typeof raw !== 'object' || !raw.label) {
            return null;
        }

        return {
            type: raw.type || 'other',
            label: raw.label || '',
            icon: raw.icon || null,
        };
    }

    function coverCard(raw) {
        raw = raw && typeof raw === 'object' ? raw : {};
        var dim = Number(raw.dim);
        if (!isFinite(dim) || dim < 0 || dim > 80) {
            dim = 40;
        }

        return {
            theme: raw.theme || '',
            kind: raw.kind || 'default',
            css: raw.css || '',
            url: raw.url || '',
            dim: dim,
            isDefault: !!raw.isDefault || (raw.kind || 'default') === 'default',
        };
    }

    function todayIsoLocal() {
        var now = new Date();
        return now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0') + '-' + String(now.getDate()).padStart(2, '0');
    }

    function blankAbsence(today) {
        return {id: 0, type: 'sick', start: today || '', end: '', num: '', legacyOpen: false};
    }

    function parseIso(iso) {
        var parts = String(iso || '').split('-');
        if (parts.length !== 3) {
            return null;
        }
        var date = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
        if (date.getFullYear() !== Number(parts[0]) || date.getMonth() !== Number(parts[1]) - 1) {
            return null;
        }

        return date;
    }

    function isoFromDate(date) {
        return date.getFullYear() + '-' + String(date.getMonth() + 1).padStart(2, '0') + '-' + String(date.getDate()).padStart(2, '0');
    }

    function calendarDays(start, end) {
        var from = parseIso(start);
        var to = parseIso(end);
        if (!from || !to) {
            return 0;
        }

        var utcFrom = Date.UTC(from.getFullYear(), from.getMonth(), from.getDate());
        var utcTo = Date.UTC(to.getFullYear(), to.getMonth(), to.getDate());

        return Math.round((utcTo - utcFrom) / 86400000) + 1;
    }

    function workDays(start, end) {
        var from = parseIso(start);
        var to = parseIso(end);
        if (!from || !to || to < from) {
            return 0;
        }
        var count = 0;
        var cursor = new Date(from.getTime());
        while (cursor.getTime() <= to.getTime()) {
            var day = cursor.getDay();
            if (day !== 0 && day !== 6) {
                count += 1;
            }
            cursor.setDate(cursor.getDate() + 1);
        }

        return count;
    }

    function plural(count, one, few, many) {
        var abs = Math.abs(count) % 100;
        var last = abs % 10;
        if (abs > 10 && abs < 20) {
            return many;
        }
        if (last > 1 && last < 5) {
            return few;
        }
        if (last === 1) {
            return one;
        }

        return many;
    }

    function rangesOverlap(start, end, otherStart, otherEnd) {
        if (!start || !otherStart) {
            return false;
        }
        if (end && otherStart > end) {
            return false;
        }
        if (otherEnd && start > otherEnd) {
            return false;
        }

        return true;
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
                mobileError: false,
                innerPhoneError: false,
                emailError: false,
                officeError: false,
                mobPhonesErrors: {},
                workPhonesErrors: {},
                modal: '',
                pop: null,
                lockSvg: LOCK_SVG,
                consentWithdrawTermsIcon: CONSENT_WITHDRAW_TERMS_ICON,
                photoModal: {file: null, removed: false, preview: '', error: ''},
                coverModal: {theme: '', file: null, previewUrl: '', fileName: '', dim: 40, reset: false, error: '', busy: false},
                absences: [],
                absToday: '',
                absencesLoaded: false,
                absOpen: false,
                absForm: blankAbsence(''),
                absError: '',
                absBusy: false,
                absManualTypes: [
                    {id: 'sick', icon: 'thermo', labelKey: 'BELVEB_PROFILE_ABS_SICK'},
                    {id: 'trip', icon: 'brief', labelKey: 'BELVEB_PROFILE_ABS_TRIP'},
                    {id: 'training', icon: 'study', labelKey: 'BELVEB_PROFILE_ABS_TRAINING'},
                ],
                consentWithdrawRole: '',
                consentWithdrawBusy: false,
            };
        },
        computed: {
            consentItems: function () {
                return Array.isArray(this.saved.consents.items) ? this.saved.consents.items : [];
            },
            canEdit: function () {
                return !!this.payload.canEdit;
            },
            canEditPhoto: function () {
                return !!(this.draft && this.draft.pv && this.draft.pv.photo);
            },
            canEditMobile: function () {
                return !!(this.draft && this.draft.pv && this.draft.pv.phone);
            },
            mobPhonesReady: function () {
                return !!this.payload.mobPhonesReady;
            },
            maxMobPhones: function () {
                var limit = parseInt(this.payload.maxMobPhones, 10);
                return isFinite(limit) && limit > 0 ? limit : 5;
            },
            canAddMobPhone: function () {
                if (!this.draft || !Array.isArray(this.draft.mobPhones)) {
                    return false;
                }

                return this.draft.mobPhones.length < this.maxMobPhones;
            },
            workPhonesReady: function () {
                return !!this.payload.workPhonesReady;
            },
            maxWorkPhones: function () {
                var limit = parseInt(this.payload.maxWorkPhones, 10);
                return isFinite(limit) && limit > 0 ? limit : 5;
            },
            canAddWorkPhone: function () {
                if (!this.draft || !Array.isArray(this.draft.workPhones)) {
                    return false;
                }

                return this.draft.workPhones.length < this.maxWorkPhones;
            },
            savedWorkLines: function () {
                var lines = [];
                var work = this.saved.phone || '';
                if (work) {
                    lines.push({
                        text: work,
                        href: this.saved.phoneHref || '',
                    });
                }
                var extras = Array.isArray(this.saved.workPhones) ? this.saved.workPhones : [];
                var hrefs = Array.isArray(this.saved.workPhonesHrefs) ? this.saved.workPhonesHrefs : [];
                for (var i = 0; i < extras.length; i++) {
                    if (!extras[i]) {
                        continue;
                    }
                    lines.push({
                        text: extras[i],
                        href: hrefs[i] || '',
                    });
                }

                return lines;
            },
            showSavedBirthday: function () {
                return !!(this.saved.birthday && this.saved.pv && this.saved.pv.birthday);
            },
            savedMobileLines: function () {
                if (this.saved.pv && !this.saved.pv.phone) {
                    return [];
                }
                var lines = [];
                var mobile = this.saved.mobile || '';
                if (mobile) {
                    lines.push({
                        text: mobile,
                        href: this.saved.mobileHref || '',
                    });
                }
                var extras = Array.isArray(this.saved.mobPhones) ? this.saved.mobPhones : [];
                var hrefs = Array.isArray(this.saved.mobPhonesHrefs) ? this.saved.mobPhonesHrefs : [];
                for (var i = 0; i < extras.length; i++) {
                    if (!extras[i]) {
                        continue;
                    }
                    lines.push({
                        text: extras[i],
                        href: hrefs[i] || '',
                    });
                }

                return lines;
            },
            instructionFileHref: function () {
                var item = this.saved.instruction;
                if (!item || !item.hasFile) {
                    return '';
                }
                if (this.payload.instructionDownloadUrl) {
                    return withSession(this.payload.instructionDownloadUrl);
                }

                return item.file || '';
            },
            assets: function () {
                return this.payload.assets || {};
            },
            shownCover: function () {
                var cover = this.saved.cover || {};
                var url = cover.url || '';
                if (!url && !cover.css) {
                    url = this.assets.cover;
                }

                return {
                    kind: cover.kind || 'default',
                    url: url,
                    css: cover.css || '',
                    dim: typeof cover.dim === 'number' ? cover.dim : 40,
                };
            },
            coverThemes: function () {
                return this.payload.coverThemes || [];
            },
            coverPreview: function () {
                var modal = this.coverModal;
                if (modal.theme === 'custom') {
                    return {kind: 'file', url: modal.previewUrl || '', css: ''};
                }
                if (!modal.theme) {
                    return {kind: 'default', url: this.assets.cover, css: ''};
                }
                var theme = null;
                this.coverThemes.some(function (item) {
                    if (item.code === modal.theme) {
                        theme = item;
                        return true;
                    }

                    return false;
                });
                if (!theme) {
                    return {kind: 'default', url: this.assets.cover, css: ''};
                }
                if (theme.type === 'gradient') {
                    return {kind: 'theme', url: '', css: theme.css || ''};
                }

                return {kind: 'theme', url: theme.image || '', css: ''};
            },
            ownPicked: function () {
                return this.coverModal.theme === 'custom';
            },
            profileAvatar: function () {
                var view = Object.assign({}, this.saved.avatar || {});
                view.photo = this.avatarSrc || '';

                return view;
            },
            avatarSrc: function () {
                if (this.saved.pv && !this.saved.pv.photo) {
                    return '';
                }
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
                if (this.workPhonesReady && this.workPhonesDirty()) {
                    list.push(msg('BELVEB_PROFILE_DIRTY_WORK_EXTRA'));
                }
                if (this.draft.mobile !== this.saved.mobile) {
                    list.push(msg('BELVEB_PROFILE_DIRTY_MOBILE'));
                }
                if (this.mobPhonesReady && this.mobPhonesDirty()) {
                    list.push(msg('BELVEB_PROFILE_DIRTY_MOBILE_EXTRA'));
                }
                if (this.draft.inner !== this.saved.inner) {
                    list.push(msg('BELVEB_PROFILE_DIRTY_INNER'));
                }
                if (this.draft.email !== this.saved.email) {
                    list.push(msg('BELVEB_PROFILE_DIRTY_EMAIL'));
                }
                if (this.draft.address !== this.saved.address) {
                    list.push(msg('BELVEB_PROFILE_DIRTY_OFFICE'));
                }
                if (this.photoFile || (this.photoRemoved && this.saved.photo)) {
                    list.push(msg('BELVEB_PROFILE_DIRTY_PHOTO'));
                }
                if (this.pvDirty()) {
                    list.push(msg('BELVEB_PROFILE_DIRTY_CONSENTS'));
                }

                return list;
            },
            pageList: function () {
                if (!this.draft) {
                    return [];
                }

                return [];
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
                if (!this.absOpen) {
                    return '';
                }
                if (!form.start || !form.end || form.end < form.start) {
                    return '';
                }
                var days = calendarDays(form.start, form.end);
                var work = workDays(form.start, form.end);

                return msg('BELVEB_PROFILE_ABS_SUM')
                    .replace('#DAYS#', String(days))
                    .replace('#DAYS_WORD#', plural(days, msg('BELVEB_PROFILE_ABS_DAY_1'), msg('BELVEB_PROFILE_ABS_DAY_2'), msg('BELVEB_PROFILE_ABS_DAY_5')))
                    .replace('#WORK#', String(work))
                    .replace('#WORK_WORD#', plural(work, msg('BELVEB_PROFILE_ABS_WORK_1'), msg('BELVEB_PROFILE_ABS_WORK_2'), msg('BELVEB_PROFILE_ABS_WORK_5')));
            },
        },
        watch: {
            absOpen: function (open) {
                if (!open) {
                    this.destroyAbsDates();
                    return;
                }
                var self = this;
                this.$nextTick(function () {
                    self.mountAbsDates();
                });
            },
            absToday: function () {
                this.refreshAbsStartMax();
            },
            'absForm.type': function () {
                this.refreshAbsStartMax();
                if (this.absOpen) {
                    var self = this;
                    this.$nextTick(function () {
                        self.remountAbsDates();
                    });
                }
            },
            'absForm.start': function (value) {
                this.paintAbsDate(this.absStartPicker, value);
                this.boundAbsEnd(value);
            },
            'absForm.end': function (value) {
                this.paintAbsDate(this.absEndPicker, value);
            },
        },
        mounted: function () {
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
            this.destroyAbsDates();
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
            absenceBadgeIcon: function (absence) {
                var icons = this.payload.absenceIcons || {};
                var key = absence && absence.icon;
                if (!key || !icons[key]) {
                    return null;
                }
                var sizes = {
                    vacation: {width: 17, height: 17},
                    sick: {width: 16, height: 15},
                    trip: {width: 16, height: 16},
                    training: {width: 16, height: 16},
                };
                var size = sizes[key] || {width: 16, height: 16};

                return {src: icons[key], width: size.width, height: size.height};
            },
            enter: function () {
                if (!this.canEdit || this.editing) {
                    return;
                }
                var pv = copyPv(this.saved.pv);
                this.consentItems.forEach(function (item) {
                    if (!item || !item.role) {
                        return;
                    }
                    if (!Object.prototype.hasOwnProperty.call(pv, item.role)) {
                        pv[item.role] = false;
                    }
                });
                this.draft = {
                    phone: this.saved.phone,
                    mobile: pv.phone ? (this.saved.mobile || this.saved.mobileStored || '') : '',
                    inner: this.saved.inner,
                    email: this.saved.email || '',
                    address: this.saved.address || '',
                    workPhones: workPhonesBaseline(this.saved).slice(),
                    mobPhones: pv.phone ? mobPhonesBaseline(this.saved).slice() : [],
                    pv: pv,
                };
                this.photoFile = null;
                this.photoRemoved = false;
                this.photoPreview = this.saved.photo;
                this.phoneError = false;
                this.mobileError = false;
                this.innerPhoneError = false;
                this.emailError = false;
                this.officeError = false;
                this.mobPhonesErrors = {};
                this.workPhonesErrors = {};
                this.editing = true;
                markLower(true);
                this.loadAbsences();
            },
            leave: function () {
                if (this.photoPreview && this.photoPreview !== this.saved.photo) {
                    revoke(this.photoPreview);
                }
                this.revokeCoverBlob();
                this.editing = false;
                this.draft = null;
                this.photoFile = null;
                this.photoRemoved = false;
                this.photoPreview = '';
                this.modal = '';
                this.pop = null;
                this.absOpen = false;
                this.absError = '';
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
            openLock: function (event, key) {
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
                    top: rect.bottom + 6,
                    left: Math.max(8, Math.min(rect.left, window.innerWidth - 256)),
                };
            },
            onPhone: function (event) {
                this.maskPhone('phone', event);
            },
            onMobile: function (event) {
                this.maskPhone('mobile', event);
            },
            onInnerPhone: function (event) {
                if (!this.draft) {
                    return;
                }
                this.draft.inner = String(event.target.value || '').replace(/\D/g, '').slice(0, innerPhoneMaxLength);
                event.target.value = this.draft.inner;
                if (this.innerPhoneError) {
                    this.innerPhoneError = false;
                }
            },
            onEmail: function (event) {
                if (!this.draft) {
                    return;
                }
                this.draft.email = String(event.target.value || '');
                if (this.emailError) {
                    this.emailError = false;
                }
            },
            onOffice: function (event) {
                if (!this.draft) {
                    return;
                }
                this.draft.address = officeTrimToMax(event.target.value);
                event.target.value = this.draft.address;
                if (this.officeError) {
                    this.officeError = false;
                }
            },
            onMobPhone: function (event, index) {
                if (!this.draft || !Array.isArray(this.draft.mobPhones)) {
                    return;
                }
                var digits = phoneDigits(event.target.value);
                this.draft.mobPhones[index] = digits.length ? formatPhone(digits) : '';
                event.target.value = this.draft.mobPhones[index];
                if (this.mobPhonesErrors[index]) {
                    var next = Object.assign({}, this.mobPhonesErrors);
                    delete next[index];
                    this.mobPhonesErrors = next;
                }
            },
            addMobPhone: function () {
                if (!this.draft || !this.canAddMobPhone) {
                    return;
                }
                this.draft.mobPhones.push('');
            },
            removeMobPhone: function (index) {
                if (!this.draft || !Array.isArray(this.draft.mobPhones)) {
                    return;
                }
                this.draft.mobPhones.splice(index, 1);
                var next = {};
                var self = this;
                Object.keys(this.mobPhonesErrors).forEach(function (key) {
                    var old = parseInt(key, 10);
                    if (old === index) {
                        return;
                    }
                    next[old > index ? old - 1 : old] = self.mobPhonesErrors[key];
                });
                this.mobPhonesErrors = next;
            },
            mobPhonesDirty: function () {
                if (!this.draft) {
                    return false;
                }

                return !mobPhonesEqual(this.draft.mobPhones, mobPhonesBaseline(this.saved));
            },
            onWorkPhone: function (event, index) {
                if (!this.draft || !Array.isArray(this.draft.workPhones)) {
                    return;
                }
                var digits = phoneDigits(event.target.value);
                this.draft.workPhones[index] = digits.length ? formatPhone(digits) : '';
                event.target.value = this.draft.workPhones[index];
                if (this.workPhonesErrors[index]) {
                    var workNext = Object.assign({}, this.workPhonesErrors);
                    delete workNext[index];
                    this.workPhonesErrors = workNext;
                }
            },
            addWorkPhone: function () {
                if (!this.draft || !this.canAddWorkPhone) {
                    return;
                }
                this.draft.workPhones.push('');
            },
            removeWorkPhone: function (index) {
                if (!this.draft || !Array.isArray(this.draft.workPhones)) {
                    return;
                }
                this.draft.workPhones.splice(index, 1);
                var workErrNext = {};
                var selfWork = this;
                Object.keys(this.workPhonesErrors).forEach(function (key) {
                    var old = parseInt(key, 10);
                    if (old === index) {
                        return;
                    }
                    workErrNext[old > index ? old - 1 : old] = selfWork.workPhonesErrors[key];
                });
                this.workPhonesErrors = workErrNext;
            },
            workPhonesDirty: function () {
                if (!this.draft) {
                    return false;
                }

                return !workPhonesEqual(this.draft.workPhones, workPhonesBaseline(this.saved));
            },
            maskPhone: function (key, event) {
                var digits = phoneDigits(event.target.value);
                this.draft[key] = digits.length ? formatPhone(digits) : '';
                event.target.value = this.draft[key];
                this[key + 'Error'] = false;
            },
            pvDirty: function () {
                if (!this.draft) {
                    return false;
                }
                var left = this.draft.pv || {};
                var right = this.saved.pv || {};

                var keys = {};
                Object.keys(left).concat(Object.keys(right)).forEach(function (key) {
                    keys[key] = true;
                });

                return Object.keys(keys).some(function (key) {
                    return !!left[key] !== !!right[key];
                });
            },
            visibilityRole: function (key) {
                return key === 'photo' || key === 'phone' || key === 'birthday';
            },
            consentRevoked: function (item) {
                if (!item || !item.role) {
                    return false;
                }
                var codes = (this.saved.consents && this.saved.consents.codes) || {};
                var revoked = (this.saved.consents && this.saved.consents.revoked) || {};
                var id = parseInt(codes[item.role], 10);

                return id > 0 && revoked[id] === true;
            },
            cancelConsentWithdraw: function () {
                if (this.consentWithdrawBusy) {
                    return;
                }
                this.consentWithdrawRole = '';
                this.modal = '';
            },
            syncConsentGatedDisplay: function () {
                var pv = this.saved.pv || {};
                if (!pv.photo) {
                    this.saved.photo = '';
                    if (this.saved.avatar && typeof this.saved.avatar === 'object') {
                        this.saved.avatar = Object.assign({}, this.saved.avatar, {photo: ''});
                    }
                    this.photoFile = null;
                    this.photoRemoved = false;
                    this.photoPreview = '';
                    if (this.draft) {
                        this.photoFile = null;
                        this.photoRemoved = false;
                        this.photoPreview = '';
                    }
                }
                if (!pv.phone) {
                    this.saved.mobile = '';
                    this.saved.mobileStored = '';
                    this.saved.mobileHref = '';
                    this.saved.mobPhones = [];
                    this.saved.mobPhonesStored = [];
                    this.saved.mobPhonesHrefs = [];
                    if (this.draft) {
                        this.draft.mobile = '';
                        this.draft.mobPhones = [];
                    }
                }
                if (!pv.birthday) {
                    this.saved.birthday = '';
                }
            },
            headerAvatarViewForSync: function () {
                var view = Object.assign({}, this.saved.avatar || {});
                var photo = '';
                if (this.saved.pv && this.saved.pv.photo) {
                    photo = this.saved.photo || '';
                }
                view.photo = photo;

                return view;
            },
            syncSiteHeaderAvatar: function () {
                if (!this.payload.canEdit) {
                    return;
                }
                var card = this.payload.card || {};
                var viewerId = parseInt(card.USER_ID, 10) || 0;
                var subjectId = parseInt(card.SUBJECT_USER_ID, 10) || 0;
                if (viewerId < 1 || subjectId < 1 || viewerId !== subjectId) {
                    return;
                }
                var api = (window.BX && window.BX.Belveb && window.BX.Belveb.SiteHeaderAvatar)
                    || window.BelvebSiteHeaderAvatar;
                if (api && typeof api.apply === 'function') {
                    api.apply(this.headerAvatarViewForSync());
                }
            },
            applyConsentRefresh: function (data) {
                if (!data) {
                    return;
                }
                if (data.CONSENTS) {
                    this.saved.consents = cloneConsents(data.CONSENTS);
                    this.saved.pv = pvFromConsents(this.saved.consents);
                    if (this.draft) {
                        this.draft.pv = copyPv(this.saved.pv);
                    }
                    if (window.BX && BX.Belveb && BX.Belveb.AuthConsentStorage) {
                        BX.Belveb.AuthConsentStorage.syncFromConsents(this.saved.consents);
                    }
                }
                if (data.COLLEAGUE_HINTS) {
                    this.saved.hints = {
                        avatar: !!data.COLLEAGUE_HINTS.avatar,
                        phone: !!data.COLLEAGUE_HINTS.phone,
                    };
                }
                if (Object.prototype.hasOwnProperty.call(data, 'PHOTO')) {
                    this.saved.photo = data.PHOTO || '';
                    if (this.saved.avatar && typeof this.saved.avatar === 'object') {
                        this.saved.avatar = Object.assign({}, this.saved.avatar, {photo: this.saved.photo});
                    }
                    this.photoFile = null;
                    this.photoRemoved = false;
                    this.photoPreview = '';
                }
                if (Object.prototype.hasOwnProperty.call(data, 'MOBILE')) {
                    this.saved.mobile = data.MOBILE || '';
                    this.saved.mobileHref = data.MOBILE_HREF || '';
                    this.saved.mobileStored = data.MOBILE_STORED || '';
                    if (this.draft && this.draft.pv && !this.draft.pv.phone) {
                        this.draft.mobile = '';
                        this.draft.mobPhones = [];
                    }
                }
                if (Object.prototype.hasOwnProperty.call(data, 'PHONE')) {
                    this.saved.phone = data.PHONE || '';
                    this.saved.phoneHref = data.PHONE_HREF || '';
                    this.saved.phoneStored = data.PHONE_STORED || data.PHONE || '';
                }
                if (Array.isArray(data.WORK_PHONES)) {
                    this.saved.workPhones = data.WORK_PHONES.slice();
                    this.saved.workPhonesHrefs = Array.isArray(data.WORK_PHONES_HREFS) ? data.WORK_PHONES_HREFS.slice() : [];
                    this.saved.workPhonesStored = Array.isArray(data.WORK_PHONES_STORED) ? data.WORK_PHONES_STORED.slice() : [];
                    if (this.draft) {
                        this.draft.phone = this.saved.phoneStored || this.saved.phone || '';
                        this.draft.workPhones = this.saved.workPhonesStored.slice();
                    }
                }
                if (Array.isArray(data.MOB_PHONES)) {
                    this.saved.mobPhones = data.MOB_PHONES.slice();
                    this.saved.mobPhonesHrefs = Array.isArray(data.MOB_PHONES_HREFS) ? data.MOB_PHONES_HREFS.slice() : [];
                    this.saved.mobPhonesStored = Array.isArray(data.MOB_PHONES_STORED) ? data.MOB_PHONES_STORED.slice() : [];
                    if (this.draft) {
                        if (this.draft.pv && this.draft.pv.phone) {
                            this.draft.mobile = this.saved.mobileStored || this.saved.mobile || '';
                            this.draft.mobPhones = this.saved.mobPhonesStored.slice();
                        } else {
                            this.draft.mobile = '';
                            this.draft.mobPhones = [];
                        }
                    }
                }
                if (Object.prototype.hasOwnProperty.call(data, 'BIRTHDAY')) {
                    this.saved.birthday = data.BIRTHDAY || '';
                }
                this.syncConsentGatedDisplay();
                this.syncSiteHeaderAvatar();
            },
            confirmConsentWithdraw: function () {
                var role = this.consentWithdrawRole;
                if (!role || this.consentWithdrawBusy) {
                    return;
                }
                var self = this;
                this.consentWithdrawBusy = true;
                this.consentAction('revokeConsent', {role: role}, true).then(function (response) {
                    self.consentWithdrawBusy = false;
                    if (!response || !response.data) {
                        self.toastText('error', msg('BELVEB_PROFILE_CONSENT_WITHDRAW_FAIL'));
                        return;
                    }
                    self.applyConsentRefresh(response.data);
                    self.consentWithdrawRole = '';
                    self.modal = '';
                    var toastKey = 'BELVEB_PROFILE_CONSENT_WITHDRAW_OK';
                    if (response.data.PHOTO_DELETION_QUEUED) {
                        toastKey = 'BELVEB_PROFILE_CONSENT_WITHDRAW_OK_PHOTO_PENDING';
                    } else if (response.data.DATA_DELETION_QUEUED) {
                        toastKey = 'BELVEB_PROFILE_CONSENT_WITHDRAW_OK_DATA_PENDING';
                    }
                    self.toastText('success', msg(toastKey));
                }, function () {
                    self.consentWithdrawBusy = false;
                });
            },
            consentAction: function (name, data, suppressErrorToast) {
                var self = this;
                return BX.ajax.runComponentAction(this.payload.card.COMPONENT, name, {
                    mode: 'class',
                    signedParameters: this.payload.signedParameters || '',
                    data: data || {},
                }).then(function (response) {
                    return response;
                }, function () {
                    if (!suppressErrorToast) {
                        self.toastText('error', msg('BELVEB_PROFILE_CONSENT_WITHDRAW_FAIL'));
                    }

                    return null;
                });
            },
            toggleVis: function (key) {
                if (!this.draft || !this.draft.pv) {
                    return;
                }
                var wasOn = !!this.draft.pv[key];
                if (wasOn && this.saved.pv && this.saved.pv[key] && this.visibilityRole(key)) {
                    this.consentWithdrawRole = key;
                    this.modal = 'consentWithdraw';

                    return;
                }
                this.draft.pv[key] = !wasOn;
                if (key === 'phone' && this.draft.pv.phone) {
                    if (!this.draft.mobile && this.saved.mobileStored) {
                        this.draft.mobile = this.saved.mobileStored;
                    }
                    if ((!this.draft.mobPhones || !this.draft.mobPhones.length) && this.saved.mobPhonesStored.length) {
                        this.draft.mobPhones = this.saved.mobPhonesStored.slice();
                    }
                }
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
            openCover: function () {
                this.revokeCoverBlob();
                var cover = this.saved.cover || {};
                var custom = cover.kind === 'file';
                this.coverModal = {
                    theme: custom ? 'custom' : (cover.theme || ''),
                    file: null,
                    previewUrl: custom ? (cover.url || '') : '',
                    fileName: '',
                    dim: typeof cover.dim === 'number' ? cover.dim : 40,
                    reset: false,
                    error: '',
                    busy: false,
                };
                this.pop = null;
                this.modal = 'cover';
            },
            themePicked: function (theme) {
                return this.coverModal.theme === theme.code && !this.coverModal.file;
            },
            themeStyle: function (theme) {
                if (theme.type === 'gradient') {
                    return {backgroundImage: theme.css || 'none'};
                }

                return {
                    backgroundImage: theme.image ? 'url(' + theme.image + ')' : 'none',
                    backgroundSize: 'cover',
                    backgroundPosition: 'center',
                };
            },
            pickTheme: function (theme) {
                this.revokeCoverBlob();
                this.coverModal.theme = theme.code;
                this.coverModal.file = null;
                this.coverModal.previewUrl = '';
                this.coverModal.fileName = '';
                this.coverModal.reset = false;
                this.coverModal.error = '';
            },
            onCoverFile: function (event) {
                var file = event.target.files && event.target.files[0];
                event.target.value = '';
                if (!file) {
                    return;
                }
                if (imageProblem(file, this.payload.maxBytes)) {
                    this.coverModal.error = msg('BELVEB_PROFILE_COVER_BAD');
                    return;
                }
                var self = this;
                var url = URL.createObjectURL(file);
                var image = new Image();
                image.onload = function () {
                    if (self.modal !== 'cover') {
                        revoke(url);
                        return;
                    }
                    if (image.naturalWidth < 800 || image.naturalHeight < 150) {
                        revoke(url);
                        self.coverModal.error = msg('BELVEB_PROFILE_COVER_SMALL');
                        return;
                    }
                    if (image.naturalWidth > 8000 || image.naturalHeight > 8000) {
                        revoke(url);
                        self.coverModal.error = msg('BELVEB_PROFILE_COVER_HUGE');
                        return;
                    }
                    self.revokeCoverBlob();
                    self.coverModal.file = file;
                    self.coverModal.previewUrl = url;
                    self.coverModal.fileName = file.name;
                    self.coverModal.theme = 'custom';
                    self.coverModal.reset = false;
                    self.coverModal.error = '';
                };
                image.onerror = function () {
                    revoke(url);
                    self.coverModal.error = msg('BELVEB_PROFILE_COVER_BAD');
                };
                image.src = url;
            },
            resetCover: function () {
                this.revokeCoverBlob();
                this.coverModal.theme = '';
                this.coverModal.file = null;
                this.coverModal.previewUrl = '';
                this.coverModal.fileName = '';
                this.coverModal.dim = 40;
                this.coverModal.reset = true;
                this.coverModal.error = '';
            },
            closeCover: function () {
                this.revokeCoverBlob();
                this.modal = '';
            },
            revokeCoverBlob: function () {
                var url = this.coverModal && this.coverModal.previewUrl;
                if (url && String(url).indexOf('blob:') === 0) {
                    revoke(url);
                    this.coverModal.previewUrl = '';
                }
            },
            coverDirty: function () {
                var cover = this.saved.cover || {};
                var modal = this.coverModal;
                var dim = typeof cover.dim === 'number' ? cover.dim : 40;
                if (modal.file) {
                    return true;
                }
                if (modal.reset) {
                    return !cover.isDefault || dim !== 40;
                }
                var theme = cover.kind === 'file' ? 'custom' : (cover.theme || '');

                return modal.theme !== theme || Number(modal.dim) !== dim;
            },
            saveCover: function () {
                if (this.coverModal.busy) {
                    return;
                }
                if (!this.coverDirty()) {
                    this.closeCover();
                    return;
                }
                var self = this;
                var modal = this.coverModal;
                var cleared = modal.reset && !modal.file;
                var data = new FormData();
                data.append('sessid', BX.bitrix_sessid());
                data.append('signedParameters', this.payload.signedParameters || '');
                data.append('theme', cleared ? '' : modal.theme);
                data.append('dim', String(modal.dim));
                data.append('reset', cleared && Number(modal.dim) === 40 ? 'Y' : 'N');
                if (modal.file) {
                    data.append('file', modal.file);
                }
                modal.busy = true;
                modal.error = '';
                var xhr = new XMLHttpRequest();
                xhr.open('POST', withSession(this.payload.coverUrl));
                xhr.withCredentials = true;
                xhr.onload = function () {
                    modal.busy = false;
                    var body = {};
                    try {
                        body = JSON.parse(xhr.responseText || '{}');
                    } catch (error) {
                        body = {};
                    }
                    if (body.status === 'success' && body.data) {
                        self.saved.cover = coverCard(body.data);
                        self.closeCover();
                        self.toast('success', 'BELVEB_PROFILE_SAVED');
                        return;
                    }
                    var errorText = body.errors && body.errors[0] && body.errors[0].message;
                    modal.error = errorText || msg('BELVEB_PROFILE_COVER_FAIL');
                    self.toastText('error', modal.error);
                };
                xhr.onerror = function () {
                    modal.busy = false;
                    modal.error = msg('BELVEB_PROFILE_COVER_FAIL');
                    self.toast('error', 'BELVEB_PROFILE_COVER_FAIL');
                };
                xhr.send(data);
            },
            icon: function (name) {
                return ABS_ICONS[name] || '';
            },
            absenceIcon: function (item) {
                if (!item || !item.type) {
                    return 'thermo';
                }
                if (item.type === 'vacation') {
                    return 'sun';
                }
                if (item.type === 'trip') {
                    return 'brief';
                }
                if (item.type === 'training') {
                    return 'study';
                }

                return 'thermo';
            },
            setAbsType: function (type) {
                if (!type || this.absForm.type === type) {
                    return;
                }
                this.absForm.type = type;
                if (type !== 'sick') {
                    this.absForm.num = '';
                }
                this.absError = '';
            },
            refreshAbsStartMax: function () {
                if (!this.absStartPicker) {
                    return;
                }
                var today = parseIso(this.absToday);
                if (this.absForm.type === 'sick' && today) {
                    this.absStartPicker.setOptions({maxDate: today});
                } else {
                    this.absStartPicker.setOptions({maxDate: undefined});
                }
            },
            remountAbsDates: function () {
                this.destroyAbsDates();
                this.mountAbsDates();
            },
            mountAbsDates: function () {
                if (typeof Datepicker !== 'function' || !this.$refs.absStart || !this.$refs.absEnd) {
                    return;
                }
                this.destroyAbsDates();
                var today = parseIso(this.absToday);
                var startOpts = {
                    language: 'ru',
                    format: 'dd.mm.yyyy',
                    autohide: true,
                    weekStart: 1,
                    todayHighlight: true,
                };
                if (today && this.absForm.type === 'sick') {
                    startOpts.maxDate = today;
                }
                var endOpts = {
                    language: 'ru',
                    format: 'dd.mm.yyyy',
                    autohide: true,
                    weekStart: 1,
                    todayHighlight: true,
                };
                var min = parseIso(this.absForm.start);
                if (min) {
                    endOpts.minDate = min;
                }
                this.absStartPicker = new Datepicker(this.$refs.absStart, startOpts);
                this.absEndPicker = new Datepicker(this.$refs.absEnd, endOpts);
                var self = this;
                this.onAbsStart = function (event) {
                    self.applyAbsDate('start', event);
                };
                this.onAbsEnd = function (event) {
                    self.applyAbsDate('end', event);
                };
                this.$refs.absStart.addEventListener('changeDate', this.onAbsStart);
                this.$refs.absEnd.addEventListener('changeDate', this.onAbsEnd);
                this.paintAbsDate(this.absStartPicker, this.absForm.start);
                this.paintAbsDate(this.absEndPicker, this.absForm.end);
            },
            destroyAbsDates: function () {
                if (this.$refs.absStart && this.onAbsStart) {
                    this.$refs.absStart.removeEventListener('changeDate', this.onAbsStart);
                }
                if (this.$refs.absEnd && this.onAbsEnd) {
                    this.$refs.absEnd.removeEventListener('changeDate', this.onAbsEnd);
                }
                if (this.absStartPicker) {
                    this.absStartPicker.destroy();
                    this.absStartPicker = null;
                }
                if (this.absEndPicker) {
                    this.absEndPicker.destroy();
                    this.absEndPicker = null;
                }
            },
            paintAbsDate: function (picker, iso) {
                if (!picker) {
                    return;
                }
                var next = parseIso(iso);
                var current = picker.getDate();
                if (!next) {
                    if (current) {
                        picker.setDate({clear: true});
                    }
                    return;
                }
                if (current && isoFromDate(current) === iso) {
                    return;
                }
                picker.setDate(next, {autohide: false});
            },
            applyAbsDate: function (key, event) {
                var date = event.detail && event.detail.date;
                var iso = date ? isoFromDate(date) : '';
                if (this.absForm[key] === iso) {
                    return;
                }
                this.absForm[key] = iso;
                this.absError = '';
            },
            boundAbsEnd: function (iso) {
                if (!this.absEndPicker) {
                    return;
                }
                var min = parseIso(iso);
                if (min) {
                    this.absEndPicker.setOptions({minDate: min});
                }
            },
            openAbsence: function () {
                var today = this.absToday || todayIsoLocal();
                this.absForm = blankAbsence(today);
                this.absError = '';
                this.absOpen = true;
                if (this.absencesLoaded && this.absToday && !this.absForm.id) {
                    this.absForm.start = this.absToday;
                }
            },
            cancelAbsence: function () {
                this.absOpen = false;
                this.absError = '';
            },
            daysMatch: function (days) {
                var form = this.absForm;
                if (!form.start || !form.end) {
                    return false;
                }

                return calendarDays(form.start, form.end) === days;
            },
            setDays: function (days) {
                var start = this.absForm.start || (this.absForm.type === 'sick' ? this.absToday : '');
                if (!start && this.absForm.type !== 'sick') {
                    start = this.absToday || '';
                }
                if (!start) {
                    return;
                }
                this.absForm.start = start;
                this.absForm.end = addDays(start, days - 1);
                this.absError = '';
            },
            loadAbsences: function () {
                var self = this;
                this.absencesLoaded = false;
                this.absenceAction('list', {}).then(function (response) {
                    try {
                        if (response && response.data) {
                            self.absences = response.data.items || [];
                            self.absToday = response.data.today || '';
                            if (self.absOpen && !self.absForm.id && self.absToday) {
                                self.absForm.start = self.absToday;
                            }
                        }
                    } finally {
                        self.absencesLoaded = true;
                    }
                }, function () {
                    self.absencesLoaded = true;
                });
            },
            absenceAction: function (name, data) {
                var self = this;
                return BX.ajax.runComponentAction(this.payload.card.COMPONENT, name, {
                    mode: 'class',
                    signedParameters: this.payload.signedParameters || '',
                    data: data || {},
                }).then(function (response) {
                    return response;
                }, function (response) {
                    var text = '';
                    var errors = response && response.errors;
                    if (errors && errors[0] && errors[0].message) {
                        text = errors[0].message;
                    }
                    self.toastText('error', text || msg('BELVEB_PROFILE_ABS_FAIL'));
                    return null;
                });
            },
            absenceProblem: function () {
                var form = this.absForm;
                if (!form.start) {
                    return msg('BELVEB_PROFILE_ABS_ERR_START');
                }
                if (form.type === 'sick' && this.absToday && form.start > this.absToday) {
                    return msg('BELVEB_PROFILE_ABS_ERR_FUTURE_SICK');
                }
                if (!form.end && !form.legacyOpen) {
                    return msg('BELVEB_PROFILE_ABS_ERR_END');
                }
                if (form.end && form.end < form.start) {
                    return msg('BELVEB_PROFILE_ABS_ERR_ORDER');
                }
                var end = form.end || '';
                var hit = null;
                this.absences.some(function (item) {
                    if (form.id && item.id === form.id) {
                        return false;
                    }
                    if (rangesOverlap(form.start, end, item.start, item.open ? '' : item.end)) {
                        hit = item;
                        return true;
                    }

                    return false;
                });
                if (!hit) {
                    return '';
                }

                return msg('BELVEB_PROFILE_ABS_ERR_OVERLAP')
                    .replace('#TYPE#', hit.typeLabel || '')
                    .replace('#DATES#', this.absencePeriod(hit))
                    .replace('#HR#', hit.source === 'hr' ? msg('BELVEB_PROFILE_ABS_ERR_HR') : '');
            },
            storeAbsence: function () {
                if (this.absBusy) {
                    return;
                }
                var error = this.absenceProblem();
                if (error) {
                    this.absError = error;
                    return;
                }
                var form = this.absForm;
                var creating = !form.id;
                var self = this;
                this.absBusy = true;
                this.absError = '';
                this.absenceAction(creating ? 'create' : 'update', {
                    id: form.id || 0,
                    type: form.type || 'sick',
                    start: form.start,
                    end: form.end || '',
                    open: form.legacyOpen && !form.end ? 'Y' : 'N',
                    num: form.type === 'sick' ? form.num.trim() : '',
                }).then(function (response) {
                    self.absBusy = false;
                    if (!response || !response.data) {
                        return;
                    }
                    self.applyAbsences(response.data);
                    self.absOpen = false;
                    self.toast('success', creating ? 'BELVEB_PROFILE_ABS_SAVED' : 'BELVEB_PROFILE_ABS_UPDATED');
                });
            },
            editAbsence: function (item) {
                if (!item.canEdit || !item.canDelete) {
                    return;
                }
                var legacyOpen = !!item.open && !item.end;
                this.absForm = {
                    id: item.id,
                    type: item.type || 'sick',
                    start: item.start,
                    end: item.end || '',
                    num: item.num || '',
                    legacyOpen: legacyOpen,
                };
                this.absError = '';
                this.absOpen = true;
            },
            dropAbsence: function (item) {
                if (!item.canDelete || this.absBusy) {
                    return;
                }
                var self = this;
                this.absBusy = true;
                this.absenceAction('delete', {id: item.id}).then(function (response) {
                    self.absBusy = false;
                    if (!response || !response.data) {
                        return;
                    }
                    self.applyAbsences(response.data);
                    if (self.absForm.id === item.id) {
                        self.absOpen = false;
                    }
                    self.toast('success', 'BELVEB_PROFILE_ABS_DELETED');
                });
            },
            markReturned: function (item) {
                if (!item.canReturn || this.absBusy) {
                    return;
                }
                var self = this;
                this.absBusy = true;
                this.absenceAction('markReturned', {id: item.id}).then(function (response) {
                    self.absBusy = false;
                    if (!response || !response.data) {
                        return;
                    }
                    self.applyAbsences(response.data);
                    if (self.absForm.id === item.id) {
                        self.absOpen = false;
                    }
                    self.toast('success', response.data.deleted ? 'BELVEB_PROFILE_ABS_DROPPED' : 'BELVEB_PROFILE_ABS_RETURNED');
                });
            },
            applyAbsences: function (data) {
                this.absences = data.items || [];
                if (data.today) {
                    this.absToday = data.today;
                }
                if (Object.prototype.hasOwnProperty.call(data, 'badge')) {
                    this.saved.absence = absenceCard(data.badge);
                }
            },
            absencePeriod: function (item) {
                if (item.open || !item.end) {
                    return msg('BELVEB_PROFILE_ABS_PERIOD_OPEN').replace('#DATE#', showDate(item.start));
                }

                return showDate(item.start) + ' — ' + showDate(item.end);
            },
            absenceLine: function (item) {
                var line = this.absencePeriod(item);
                if (!item.open && item.days) {
                    line += ' · ' + item.days + ' ' + plural(item.days, msg('BELVEB_PROFILE_ABS_DAY_1'), msg('BELVEB_PROFILE_ABS_DAY_2'), msg('BELVEB_PROFILE_ABS_DAY_5'));
                }

                return line;
            },
            subLine: function (name) {
                return msg('BELVEB_PROFILE_ABS_SUB_LINE').replace('#NAME#', name);
            },
            numLine: function (num) {
                return msg('BELVEB_PROFILE_ABS_NUM_LINE').replace('#NUM#', num);
            },
            keepPrototype: function () {
                var codes = this.saved.consents.codes || {};
                var built = consentsFromPv(this.draft.pv, codes);
                this.saved.pv = copyPv(this.draft.pv);
                this.saved.consents.checked = built.checked;
            },
            save: function () {
                if (!this.draft || !this.isDirty || this.saving) {
                    return;
                }
                var officeInput = document.getElementById('profile-office');
                if (officeInput) {
                    this.draft.address = String(officeInput.value || '');
                }
                this.phoneError = !phoneOk(this.draft.phone, this.saved.phoneStored || this.saved.phone);
                this.mobileError = !phoneOk(this.draft.mobile, this.saved.mobile);
                this.innerPhoneError = !innerPhoneOk(this.draft.inner, this.saved.inner);
                this.emailError = !emailOk(this.draft.email, this.saved.email);
                this.officeError = !officeOk(this.draft.address, this.saved.address);
                var mobErrors = {};
                var savedMob = mobPhonesBaseline(this.saved);
                if (Array.isArray(this.draft.mobPhones)) {
                    this.draft.mobPhones.forEach(function (item, index) {
                        if (!mobPhoneOk(item, savedMob)) {
                            mobErrors[index] = true;
                        }
                    });
                }
                var workErrors = {};
                var savedWork = workPhonesBaseline(this.saved);
                if (Array.isArray(this.draft.workPhones)) {
                    this.draft.workPhones.forEach(function (item, index) {
                        if (!workPhoneOk(item, savedWork)) {
                            workErrors[index] = true;
                        }
                    });
                }
                this.mobPhonesErrors = mobErrors;
                this.workPhonesErrors = workErrors;
                if (this.phoneError || this.mobileError || this.innerPhoneError || this.emailError || this.officeError || Object.keys(mobErrors).length > 0 || Object.keys(workErrors).length > 0) {
                    return;
                }
                var phoneChanged = this.draft.phone !== this.saved.phone;
                var mobileChanged = this.canEditMobile && this.draft.mobile !== this.saved.mobile;
                var innerChanged = this.draft.inner !== this.saved.inner;
                var emailChanged = this.draft.email !== this.saved.email;
                var officeChanged = this.draft.address !== this.saved.address;
                var mobPhonesChanged = this.canEditMobile && this.mobPhonesReady && this.mobPhonesDirty();
                var workPhonesChanged = this.workPhonesReady && this.workPhonesDirty();
                var photoChanged = this.canEditPhoto && (!!this.photoFile || (this.photoRemoved && !!this.saved.photo));
                var consentsChanged = this.pvDirty();
                if (!phoneChanged && !mobileChanged && !innerChanged && !emailChanged && !officeChanged && !mobPhonesChanged && !workPhonesChanged && !photoChanged && !consentsChanged) {
                    this.leave();
                    return;
                }
                var self = this;
                var data = new FormData();
                data.append('sessid', BX.bitrix_sessid());
                data.append('signedParameters', this.payload.signedParameters || '');
                data.append('phone', this.draft.phone);
                data.append('mobile', this.canEditMobile ? this.draft.mobile : (this.saved.mobileStored || ''));
                data.append('innerPhone', this.draft.inner || '');
                data.append('email', this.draft.email || '');
                data.append('office', this.draft.address || '');
                if (self.mobPhonesReady && self.canEditMobile) {
                    data.append('mobPhonesPosted', 'Y');
                    (self.draft.mobPhones || []).forEach(function (item) {
                        data.append('mobPhones[]', item || '');
                    });
                }
                if (self.workPhonesReady && self.canEdit) {
                    data.append('workPhonesPosted', 'Y');
                    (self.draft.workPhones || []).forEach(function (item) {
                        data.append('workPhones[]', item || '');
                    });
                }
                if (this.canEditPhoto) {
                    if (this.photoFile) {
                        data.append('photo', this.photoFile);
                    } else if (this.photoRemoved) {
                        data.append('removePhoto', 'Y');
                    }
                }
                if (consentsChanged) {
                    var codes = this.saved.consents.codes || {};
                    var built = consentsFromPv(this.draft.pv, codes);
                    data.append('agreementIdsPosted', 'Y');
                    Object.keys(built.checked).forEach(function (id) {
                        if (built.checked[id] === true) {
                            data.append('agreementIds[]', String(id));
                        }
                    });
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
                        if (self.draft) {
                            if (consentsChanged) {
                                self.keepPrototype();
                            }
                        }
                        if (body.data.CONSENTS) {
                            self.saved.consents = cloneConsents(body.data.CONSENTS);
                            self.saved.pv = pvFromConsents(self.saved.consents);
                            if (
                                consentsChanged
                                && window.BX
                                && BX.Belveb
                                && BX.Belveb.AuthConsentStorage
                            ) {
                                BX.Belveb.AuthConsentStorage.syncFromConsents(self.saved.consents);
                            }
                            self.syncConsentGatedDisplay();
                        }
                        if (body.data.COLLEAGUE_HINTS) {
                            self.saved.hints = {
                                avatar: !!body.data.COLLEAGUE_HINTS.avatar,
                                phone: !!body.data.COLLEAGUE_HINTS.phone,
                            };
                        }
                        self.saved.phone = body.data.PHONE || '';
                        self.saved.phoneHref = body.data.PHONE_HREF || '';
                        if (Object.prototype.hasOwnProperty.call(body.data, 'PHONE_STORED')) {
                            self.saved.phoneStored = body.data.PHONE_STORED || '';
                        }
                        if (Array.isArray(body.data.WORK_PHONES)) {
                            self.saved.workPhones = body.data.WORK_PHONES.slice();
                            self.saved.workPhonesHrefs = Array.isArray(body.data.WORK_PHONES_HREFS) ? body.data.WORK_PHONES_HREFS.slice() : [];
                        }
                        if (Array.isArray(body.data.WORK_PHONES_STORED)) {
                            self.saved.workPhonesStored = body.data.WORK_PHONES_STORED.slice();
                        }
                        self.saved.mobile = body.data.MOBILE || '';
                        self.saved.mobileHref = body.data.MOBILE_HREF || '';
                        self.saved.mobPhones = Array.isArray(body.data.MOB_PHONES) ? body.data.MOB_PHONES.slice() : [];
                        self.saved.mobPhonesHrefs = Array.isArray(body.data.MOB_PHONES_HREFS) ? body.data.MOB_PHONES_HREFS.slice() : [];
                        if (Object.prototype.hasOwnProperty.call(body.data, 'MOBILE_STORED')) {
                            self.saved.mobileStored = body.data.MOBILE_STORED || '';
                        }
                        if (Array.isArray(body.data.MOB_PHONES_STORED)) {
                            self.saved.mobPhonesStored = body.data.MOB_PHONES_STORED.slice();
                        }
                        self.saved.inner = body.data.INNER_PHONE || '';
                        if (Object.prototype.hasOwnProperty.call(body.data, 'EMAIL')) {
                            self.saved.email = body.data.EMAIL || '';
                        }
                        if (Object.prototype.hasOwnProperty.call(body.data, 'ADDRESS')) {
                            self.saved.address = body.data.ADDRESS || '';
                        }
                        self.saved.photo = body.data.PHOTO || '';
                        if (self.saved.avatar && typeof self.saved.avatar === 'object') {
                            self.saved.avatar = Object.assign({}, self.saved.avatar, {photo: self.saved.photo});
                        }
                        if (Object.prototype.hasOwnProperty.call(body.data, 'BIRTHDAY')) {
                            self.saved.birthday = body.data.BIRTHDAY || '';
                        }
                        self.syncConsentGatedDisplay();
                        if (self.editing) {
                            self.leave();
                        }
                        self.syncSiteHeaderAvatar();
                        self.toast('success', 'BELVEB_PROFILE_SAVED');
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
