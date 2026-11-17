<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

if (defined('BELVEB_BIRTHDAY_CONGRATULATE_UI')) {
    return;
}

define('BELVEB_BIRTHDAY_CONGRATULATE_UI', true);

include __DIR__ . '/../avatar-frame.php';
include __DIR__ . '/../textarea.php';
include __DIR__ . '/../choice-chips.php';
include __DIR__ . '/../modal.php';
?>
<template id="birthday-congratulate">
<ui-modal v-if="!sent" panel-class="relative max-h-[calc(100vh-32px)] w-full max-w-[630px] overflow-hidden rounded-[20px] bg-surface" labelled-by="birthday-congratulate-title" initial-focus="#birthday-congratulate-text" @close="$emit('close')">
    <button type="button" class="absolute top-8 right-8 z-20 flex size-11 items-center justify-center rounded-full bg-tint" :aria-label="text('BELVEB_BIRTHDAY_MODAL_CLOSE')" @click="$emit('close')">
        <img :src="cross" width="16" height="16" alt="">
    </button>
    <div class="max-h-[calc(100vh-32px)] overflow-y-auto p-8" :inert="confirming ? true : undefined">
    <div class="flex items-start justify-between gap-4">
        <h2 id="birthday-congratulate-title" class="text-[30px] font-bold text-heading">{{ text('BELVEB_BIRTHDAY_MODAL_TITLE') }}</h2>
        <span class="size-11 shrink-0" aria-hidden="true"></span>
    </div>
    <div class="mt-6 flex items-center gap-5 rounded-[16px] bg-tint p-4">
        <belveb-avatar-frame :view="person.avatar || {}" :size="80" kind="birthday"></belveb-avatar-frame>
        <div class="min-w-0">
            <p class="text-[20px] font-bold text-foreground">{{ person.name }}</p>
            <p v-if="person.position" class="mt-1 text-[15px] text-muted">{{ person.position }}</p>
            <p v-if="person.department" class="mt-1 text-[15px] text-heading">{{ person.department }}</p>
        </div>
    </div>
    <label class="mt-6 block text-[15px] font-medium text-heading" for="birthday-congratulate-text">{{ text('BELVEB_BIRTHDAY_MESSAGE_LABEL') }}</label>
    <ui-textarea id="birthday-congratulate-text" class="mt-2" :model-value="message" :max="2500" :rows="5" :placeholder="text('BELVEB_BIRTHDAY_MESSAGE_PLACEHOLDER')" @update:model-value="onMessage"></ui-textarea>
    <p class="mt-6 text-[15px] font-medium text-heading">{{ text('BELVEB_BIRTHDAY_PRESETS_LABEL') }}</p>
    <ui-choice-chips class="mt-3" :options="presets" :model-value="preset" :label="text('BELVEB_BIRTHDAY_PRESETS_LABEL')" @update:model-value="preset = $event" @pick="onPick"></ui-choice-chips>
    <p id="birthday-congratulate-stickers" class="mt-6 text-[15px] font-medium text-heading">{{ text('BELVEB_BIRTHDAY_STICKERS_LABEL') }}</p>
    <div class="mt-3 grid grid-cols-4 gap-3" role="radiogroup" aria-labelledby="birthday-congratulate-stickers">
        <button
            v-for="(item, index) in stickers"
            :key="item.code"
            type="button"
            role="radio"
            class="aspect-square cursor-pointer rounded-[10px] border bg-transparent hover:bg-tint"
            :class="item.code === sticker ? 'border-[#95a3f5]' : 'border-border'"
            :aria-checked="item.code === sticker ? 'true' : 'false'"
            :aria-label="item.label"
            @click="sticker = item.code"
            @keydown="onStickerKey($event, index)"
        >
            <img class="h-full w-full object-contain" :src="item.src" alt="">
        </button>
    </div>
    <div class="mt-8 flex items-center gap-4">
        <button id="birthday-congratulate-cancel" type="button" class="btn h-[65px] w-[217px] cursor-pointer rounded-[10px] border border-muted-soft bg-border text-[20px] font-medium text-muted" @click="askCancel">{{ text('BELVEB_BIRTHDAY_CANCEL') }}</button>
        <button type="button" class="btn h-[65px] flex-1 gap-2.5 rounded-[10px] text-[20px] font-medium" :class="sendClass" :disabled="sending || !message.trim()" @click="send"><img v-if="sending" class="animate-spin" :src="spin" width="35" height="35" alt="">{{ sending ? text('BELVEB_BIRTHDAY_SENDING') : text('BELVEB_BIRTHDAY_SEND') }}</button>
    </div>
    <p v-if="error" class="mt-3 text-[15px] text-toast-error" role="alert">{{ error }}</p>
    </div>
    <div v-if="confirming" class="absolute inset-0 z-10 flex items-center justify-center bg-heading/20 p-4 backdrop-blur-sm" @click.self="dismissConfirm">
        <div class="w-max max-w-full rounded-[20px] bg-surface px-7 pb-7 pt-[17px]" role="dialog" aria-modal="true" aria-labelledby="birthday-congratulate-discard-title" @click.stop>
            <div class="max-w-[324px]">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex size-[50px] shrink-0 items-center justify-center rounded-[10px] bg-[#ffd9dd]">
                        <img :src="cancelIcon" width="30" height="30" alt="">
                    </div>
                    <button type="button" class="flex size-[30px] shrink-0 items-center justify-center rounded-full bg-tint" :aria-label="text('BELVEB_BIRTHDAY_DISCARD_BACK')" @click="dismissConfirm">
                        <img :src="cross" width="18" height="18" alt="">
                    </button>
                </div>
                <h2 id="birthday-congratulate-discard-title" class="mt-[15px] text-[20px] font-bold leading-[22px] text-heading">{{ text('BELVEB_BIRTHDAY_DISCARD_TITLE') }}</h2>
                <p class="mt-[5px] text-[15px] leading-4 text-foreground">{{ text('BELVEB_BIRTHDAY_DISCARD_TEXT') }}</p>
            </div>
            <div class="mt-[15px] flex items-center gap-2.5">
                <button id="birthday-congratulate-back" type="button" class="btn h-10 shrink-0 whitespace-nowrap rounded-[10px] bg-border px-4 text-[15px] font-normal leading-4 text-muted" @click="dismissConfirm">{{ text('BELVEB_BIRTHDAY_DISCARD_BACK') }}</button>
                <button type="button" class="btn h-10 shrink-0 whitespace-nowrap rounded-[10px] bg-[#eb4254] px-7 text-[15px] font-normal leading-4 text-white" @click="$emit('close')">{{ text('BELVEB_BIRTHDAY_MODAL_CLOSE') }}</button>
            </div>
        </div>
    </div>
</ui-modal>
<ui-modal v-else panel-class="relative w-full max-w-[630px] rounded-[20px] bg-surface px-8 pb-8 pt-8" labelled-by="birthday-sent-title" initial-focus="#birthday-sent-done" @close="finish">
    <button type="button" class="absolute top-8 right-8 z-20 flex size-11 items-center justify-center rounded-full bg-tint" :aria-label="text('BELVEB_BIRTHDAY_MODAL_CLOSE')" @click="finish">
        <img :src="cross" width="16" height="16" alt="">
    </button>
    <div class="flex flex-col items-center px-4 pt-8 text-center">
        <div class="flex size-[155px] items-center justify-center rounded-full bg-tint">
            <img :src="sentIcon" width="85" height="85" alt="">
        </div>
        <h2 id="birthday-sent-title" class="mt-[15px] text-[30px] font-bold leading-8 text-heading">{{ text('BELVEB_BIRTHDAY_SENT') }}</h2>
        <p class="mt-[15px] max-w-[447px] text-[25px] leading-[27px] text-foreground">{{ sentText }}</p>
        <button id="birthday-sent-done" type="button" class="btn btn-primary mt-6 h-[65px] w-[288px] cursor-pointer rounded-[10px] text-[20px] font-medium" @click="finish">{{ text('BELVEB_BIRTHDAY_SENT_DONE') }}</button>
        <p class="mt-6 text-[18px] leading-[27px] text-muted">{{ timerText }}</p>
    </div>
</ui-modal>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('birthday-congratulate', {
    props: {
        person: {type: Object, required: true},
        stickers: {type: Array, default: function () { return []; }},
        presets: {type: Array, default: function () { return []; }},
        component: {type: String, default: 'belveb:employers.birthdays'},
    },
    emits: ['close', 'done', 'blocked'],
    data: function () {
        return {
            message: '',
            preset: '',
            sticker: (this.stickers[0] && this.stickers[0].code) || '',
            sending: false,
            error: '',
            confirming: false,
            sent: false,
            left: 5,
            timer: 0,
        };
    },
    computed: {
        cross: function () {
            return BX.message('BELVEB_BIRTHDAY_CROSS') || '';
        },
        cancelIcon: function () {
            return BX.message('BELVEB_BIRTHDAY_CANCEL_ICON') || '';
        },
        spin: function () {
            return BX.message('BELVEB_BIRTHDAY_SPIN') || '';
        },
        sentIcon: function () {
            return BX.message('BELVEB_BIRTHDAY_SENT_ICON') || '';
        },
        sendClass: function () {
            if (this.sending) {
                return 'cursor-default border border-[rgba(91,120,251,0.6)] bg-[rgba(91,120,251,0.6)] text-white';
            }
            if (!this.message.trim()) {
                return 'cursor-default border border-muted-soft bg-border text-muted';
            }
            return 'btn-primary cursor-pointer hover:border-[rgba(91,120,251,0.6)] hover:bg-[#a4acff] focus-visible:border-[rgba(91,120,251,0.6)] focus-visible:bg-[#a4acff]';
        },
        sentText: function () {
            var name = ((this.person && (this.person.first || this.person.name)) || '').trim();
            return this.text('BELVEB_BIRTHDAY_SENT_TEXT').replace('#NAME#', name);
        },
        timerText: function () {
            return this.text('BELVEB_BIRTHDAY_SENT_TIMER').replace('#N#', String(this.left));
        },
    },
    beforeUnmount: function () {
        if (this.timer) {
            clearInterval(this.timer);
            this.timer = 0;
        }
    },
    methods: {
        text: function (key) {
            return BX.message(key) || '';
        },
        askCancel: function () {
            this.confirming = true;
            this.$nextTick(function () {
                var back = document.getElementById('birthday-congratulate-back');
                if (back) {
                    back.focus();
                }
            });
        },
        dismissConfirm: function () {
            this.confirming = false;
            this.$nextTick(function () {
                var cancel = document.getElementById('birthday-congratulate-cancel');
                if (cancel) {
                    cancel.focus();
                }
            });
        },
        onMessage: function (value) {
            this.message = value;
            this.preset = this.matchingPreset(value);
        },
        onPick: function (option) {
            var known = false;
            var i;
            for (i = 0; i < this.presets.length; i++) {
                if (this.message === this.presets[i].text) {
                    known = true;
                }
            }
            var next = (!this.message.trim() || known) ? option.text : (this.message.replace(/\s+$/, '') + ' ' + option.text);
            if (next.length > 2500) {
                next = next.slice(0, 2500);
            }
            this.message = next;
            this.preset = this.matchingPreset(next);
            this.$nextTick(function () {
                var field = document.getElementById('birthday-congratulate-text');
                if (!field) {
                    return;
                }
                field.focus();
                var end = field.value.length;
                field.setSelectionRange(end, end);
            });
        },
        matchingPreset: function (value) {
            var i;
            for (i = 0; i < this.presets.length; i++) {
                if (this.presets[i].text === value) {
                    return this.presets[i].code;
                }
            }
            return '';
        },
        onStickerKey: function (event, index) {
            if (event.key !== 'ArrowRight' && event.key !== 'ArrowLeft') {
                return;
            }
            event.preventDefault();
            var next = index + (event.key === 'ArrowRight' ? 1 : -1);
            if (next < 0) {
                next = this.stickers.length - 1;
            }
            if (next >= this.stickers.length) {
                next = 0;
            }
            if (!this.stickers[next]) {
                return;
            }
            this.sticker = this.stickers[next].code;
            var button = event.currentTarget.parentNode.children[next];
            if (button) {
                button.focus();
            }
        },
        send: function () {
            if (this.sending || !this.message.trim()) {
                return;
            }
            var self = this;
            this.sending = true;
            this.error = '';
            BX.ajax.runComponentAction(this.component, 'congratulate', {
                mode: 'class',
                data: {
                    userId: this.person.id,
                    message: this.message,
                    sticker: this.sticker,
                    preset: this.preset,
                },
            }).then(function () {
                self.sending = false;
                self.sent = true;
                self.armTimer();
            }, function (response) {
                self.sending = false;
                var error = response && response.errors && response.errors[0] ? response.errors[0] : {};
                var code = error.code || '';
                var message = error.message || self.text('BELVEB_BIRTHDAY_ERROR_INTERNAL');
                if (code === 'already') {
                    if (BX.BelvebToast) {
                        BX.BelvebToast.show('error', message);
                    }
                    self.$emit('done');
                    self.$emit('close');
                    return;
                }
                if (code === 'window' || code === 'recipient' || code === 'self') {
                    if (BX.BelvebToast) {
                        BX.BelvebToast.show('error', message);
                    }
                    self.$emit('blocked');
                    self.$emit('close');
                    return;
                }
                self.error = message;
            });
        },
        armTimer: function () {
            var self = this;
            this.left = 5;
            this.timer = setInterval(function () {
                self.left -= 1;
                if (self.left <= 0) {
                    self.finish();
                }
            }, 1000);
        },
        finish: function () {
            if (this.timer) {
                clearInterval(this.timer);
                this.timer = 0;
            }
            this.$emit('done');
            this.$emit('close');
        },
    },
    template: '#birthday-congratulate',
});
</script>
