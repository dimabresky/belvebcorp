<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="vacancies-apply-modal">
    <ui-modal
        panel-class="w-full max-w-[448px]"
        labelled-by="vacancy-apply-title"
        initial-focus="#vacancy-apply-comment"
        @close="onClose"
    >
        <div class="relative rounded-[20px] bg-surface px-6 py-6 shadow-[0_25px_50px_-12px_rgba(0,0,0,0.25)]">
            <button
                type="button"
                class="absolute top-4 right-4 inline-flex size-8 items-center justify-center"
                :aria-label="text('BELVEB_VACANCIES_FORM_CLOSE')"
                :disabled="form.sending"
                @click="$emit('close')"
            >
                <img :src="images + 'icon-close.svg'" width="16" height="16" alt="">
            </button>
            <p class="text-[13px] text-muted">{{ text('BELVEB_VACANCIES_FORM_TITLE') }}</p>
            <h2 id="vacancy-apply-title" class="mt-1 text-[20px] font-bold leading-6 text-foreground">{{ vacancy.name }}</h2>
            <p v-if="vacancy.department" class="mt-0.5 text-[14px] text-muted">{{ vacancy.department }}</p>
            <div class="mt-4">
                <label class="text-[13px] text-muted" for="vacancy-apply-name">{{ text('BELVEB_VACANCIES_FORM_NAME') }}</label>
                <div class="relative mt-1">
                    <input
                        id="vacancy-apply-name"
                        class="h-[45px] w-full rounded-[10px] border border-border bg-canvas pr-10 pl-3 text-[15px] text-foreground"
                        :value="user && user.fullName ? user.fullName : ''"
                        readonly
                        disabled
                    >
                    <img class="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2" :src="images + 'icon-lock.svg'" width="16" height="16" alt="">
                </div>
            </div>
            <div class="mt-3">
                <label class="text-[13px] text-muted" for="vacancy-apply-phone">{{ text('BELVEB_VACANCIES_FORM_PHONE') }}</label>
                <div class="relative mt-1">
                    <input
                        id="vacancy-apply-phone"
                        class="h-[45px] w-full rounded-[10px] border border-border bg-canvas pr-10 pl-3 text-[15px] text-foreground"
                        :value="user && user.phone ? user.phone : ''"
                        readonly
                        disabled
                    >
                    <img class="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2" :src="images + 'icon-lock.svg'" width="16" height="16" alt="">
                </div>
                <p v-if="!user || !user.phone" class="mt-1 text-[13px] text-muted">
                    <a class="text-primary underline" :href="user && user.profileUrl ? user.profileUrl : '/profile/'">{{ text('BELVEB_VACANCIES_FORM_PHONE_HINT') }}</a>
                </p>
                <p v-else class="mt-1 text-[13px] text-muted">{{ text('BELVEB_VACANCIES_FORM_LOCKED') }}</p>
            </div>
            <div class="mt-3">
                <label class="text-[13px] text-muted" for="vacancy-apply-comment">
                    {{ text('BELVEB_VACANCIES_FORM_COMMENT') }}
                    <span>{{ text('BELVEB_VACANCIES_FORM_COMMENT_OPTIONAL') }}</span>
                </label>
                <ui-textarea
                    id="vacancy-apply-comment"
                    class="mt-1"
                    :model-value="form.comment"
                    :max="limits.commentMax || 2000"
                    :rows="4"
                    :placeholder="text('BELVEB_VACANCIES_FORM_COMMENT_PLACEHOLDER')"
                    :disabled="form.sending"
                    :aria-invalid="form.errors.comment ? 'true' : 'false'"
                    @update:model-value="$emit('update:comment', $event)"
                ></ui-textarea>
                <p v-if="form.errors.comment" class="mt-1 text-[13px] text-toast-error" id="vacancy-apply-comment-error">{{ form.errors.comment }}</p>
            </div>
            <div class="mt-3">
                <p class="text-[13px] text-muted">{{ text('BELVEB_VACANCIES_FORM_RESUME') }}</p>
                <label
                    class="mt-1 flex cursor-pointer flex-col items-center justify-center rounded-[10px] border border-dashed border-muted-soft px-4 py-6 text-center"
                    :class="form.errors.file ? 'border-toast-error' : ''"
                >
                    <input
                        class="sr-only"
                        type="file"
                        accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
                        :disabled="form.sending"
                        @change="onPick"
                    >
                    <img :src="images + 'icon-clip.svg'" width="24" height="24" alt="">
                    <span v-if="!form.file" class="mt-2 text-[14px] text-foreground">{{ text('BELVEB_VACANCIES_FORM_RESUME_HINT') }}</span>
                    <span v-if="!form.file" class="mt-1 text-[13px] text-muted">{{ text('BELVEB_VACANCIES_FORM_RESUME_TYPES') }}</span>
                    <span v-else class="mt-2 text-[14px] text-foreground">{{ form.file.name }} · {{ form.fileSizeText }}</span>
                </label>
                <button
                    v-if="form.file"
                    type="button"
                    class="mt-1 text-[13px] text-primary"
                    :aria-label="text('BELVEB_VACANCIES_FORM_RESUME_REMOVE')"
                    :disabled="form.sending"
                    @click="$emit('clear-file')"
                >×</button>
                <p v-if="form.errors.file" class="mt-1 text-[13px] text-toast-error">{{ form.errors.file }}</p>
            </div>
            <label class="vacancy-consent mt-4 flex items-start gap-2 text-[13px] leading-4 text-foreground">
                <input
                    type="checkbox"
                    class="mt-0.5 size-[16px] rounded-[3px] border border-muted-soft"
                    :checked="form.consent"
                    :disabled="form.sending"
                    :aria-invalid="form.errors.consent ? 'true' : 'false'"
                    @change="$emit('update:consent', $event.target.checked)"
                >
                <span>
                    {{ text('BELVEB_VACANCIES_FORM_CONSENT') }}
                    <a
                        v-if="urls.consent"
                        class="text-primary underline"
                        :href="urls.consent"
                        target="_blank"
                        rel="noopener"
                    >{{ text('BELVEB_VACANCIES_FORM_CONSENT_LINK') }}</a>
                    <template v-else>{{ text('BELVEB_VACANCIES_FORM_CONSENT_LINK') }}</template>
                    {{ text('BELVEB_VACANCIES_FORM_CONSENT_TAIL') }}
                </span>
            </label>
            <p v-if="form.errors.consent" class="mt-1 text-[13px] text-toast-error">{{ form.errors.consent }}</p>
            <div class="vacancy-form-actions">
                <button
                    type="button"
                    class="vacancy-form-cancel"
                    :disabled="form.sending"
                    @click="$emit('close')"
                >{{ text('BELVEB_VACANCIES_FORM_CANCEL') }}</button>
                <button
                    type="button"
                    class="vacancy-form-send"
                    :disabled="form.sending || !form.consent"
                    @click="$emit('send')"
                >{{ form.sending ? (form.progress ? form.progress + '%' : text('BELVEB_VACANCIES_FORM_SENDING')) : text('BELVEB_VACANCIES_FORM_SEND') }}</button>
            </div>
        </div>
    </ui-modal>
</template>
