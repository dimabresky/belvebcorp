<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="birthday-congratulate">
<ui-modal v-if="!parked" :panel-class="panelClass" :labelled-by="sent ? 'birthday-sent-title' : 'birthday-congratulate-title'" :initial-focus="sent ? '#birthday-sent-done' : '#birthday-congratulate-text'" @close="onModalClose">
    <button type="button" class="absolute top-8 right-8 z-20 flex size-11 items-center justify-center rounded-full bg-tint" :aria-label="text('BELVEB_BIRTHDAY_MODAL_CLOSE')" @click="onModalClose">
        <img :src="cross" width="16" height="16" alt="">
    </button>
    <transition name="birthday-fade" mode="out-in">
    <div v-if="!sent" key="form" class="max-h-[calc(100vh-32px)] overflow-y-auto p-8" :inert="confirming ? true : undefined">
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
    <ui-textarea id="birthday-congratulate-text" class="mt-2" :model-value="message" :max="2500" :rows="5" :disabled="sending" :flash="flash" :placeholder="text('BELVEB_BIRTHDAY_MESSAGE_PLACEHOLDER')" @update:model-value="message = $event"></ui-textarea>
    <p class="mt-6 text-[15px] font-medium text-heading">{{ text('BELVEB_BIRTHDAY_PRESETS_LABEL') }}</p>
    <ui-choice-chips class="mt-3" multiple :options="presetList" :active-codes="activeCodes" :disabled="sending" :label="text('BELVEB_BIRTHDAY_PRESETS_LABEL')" @pick="onPick"></ui-choice-chips>
    <p id="birthday-congratulate-stickers" class="mt-6 text-[15px] font-medium text-heading">{{ text('BELVEB_BIRTHDAY_STICKERS_LABEL') }}</p>
    <div class="mt-3 grid grid-cols-4 gap-3" role="radiogroup" aria-labelledby="birthday-congratulate-stickers">
        <button
            v-for="(item, index) in stickerList"
            :key="item.code"
            type="button"
            role="radio"
            class="aspect-square cursor-pointer rounded-[10px] border bg-transparent hover:bg-tint disabled:cursor-default disabled:opacity-60"
            :class="item.code === sticker ? 'border-[#95a3f5]' : 'border-border'"
            :aria-checked="item.code === sticker ? 'true' : 'false'"
            :aria-label="item.label"
            :disabled="sending"
            @click="toggleSticker(item.code)"
            @keydown="onStickerKey($event, index)"
        >
            <img class="h-full w-full object-contain" :src="item.src" alt="">
        </button>
    </div>
    <div class="mt-8 flex items-center gap-4">
        <button id="birthday-congratulate-cancel" type="button" class="btn h-[65px] w-[217px] rounded-[10px] border border-muted-soft bg-border text-[20px] font-medium text-muted" :disabled="sending" @click="askCancel">{{ text('BELVEB_BIRTHDAY_CANCEL') }}</button>
        <button type="button" class="btn h-[65px] flex-1 gap-2.5 rounded-[10px] text-[20px] font-medium" :class="sendClass" :disabled="!canSend" @click="send"><img v-if="sending" class="animate-spin" :src="spin" width="35" height="35" alt="">{{ sending ? text('BELVEB_BIRTHDAY_SENDING') : text('BELVEB_BIRTHDAY_SEND') }}</button>
    </div>
    <p v-if="error" class="mt-3 text-[15px] text-toast-error" role="alert">{{ error }}</p>
    </div>
    <div v-else key="sent" class="relative flex flex-col items-center px-8 pt-16 pb-8 text-center">
        <div class="birthday-confetti" data-birthday-confetti aria-hidden="true">
            <i v-for="piece in confetti" :key="piece.id" :style="piece.style"></i>
        </div>
        <div class="birthday-sent-check flex size-[155px] items-center justify-center rounded-full bg-tint">
            <img :src="sentIcon" width="85" height="85" alt="">
        </div>
        <h2 id="birthday-sent-title" class="mt-[15px] text-[30px] font-bold leading-8 text-heading">{{ text('BELVEB_BIRTHDAY_SENT') }}</h2>
        <p class="mt-[15px] max-w-[447px] text-[25px] leading-[27px] text-foreground">{{ sentText }}</p>
        <button id="birthday-sent-done" type="button" class="btn btn-primary mt-6 h-[65px] w-[288px] cursor-pointer rounded-[10px] text-[20px] font-medium" @click="finish">{{ text('BELVEB_BIRTHDAY_SENT_DONE') }}</button>
        <p class="mt-6 text-[18px] leading-[27px] text-muted">{{ timerText }}</p>
    </div>
    </transition>
    <div v-if="confirming && !sent" class="absolute inset-0 z-10 flex items-center justify-center bg-heading/20 p-4 backdrop-blur-sm" @click.self="dismissConfirm">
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
                <button type="button" class="btn h-10 shrink-0 whitespace-nowrap rounded-[10px] bg-[#eb4254] px-7 text-[15px] font-normal leading-4 text-white" @click="onModalClose">{{ text('BELVEB_BIRTHDAY_MODAL_CLOSE') }}</button>
            </div>
        </div>
    </div>
</ui-modal>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('birthday-congratulate', {
    props: {
        person: {type: Object, required: true},
        stickers: {type: Array, default: function () {
            var config = BX.BelvebCongratulate && BX.BelvebCongratulate.config;
            return (config && config.stickers) || [];
        }},
        presets: {type: Array, default: function () {
            var config = BX.BelvebCongratulate && BX.BelvebCongratulate.config;
            return (config && config.presets) || [];
        }},
        component: {type: String, default: function () {
            var config = BX.BelvebCongratulate && BX.BelvebCongratulate.config;
            return (config && config.component) || '';
        }},
    },
    emits: ['close', 'done', 'blocked'],
    data: function () {
        return {
            message: '',
            sticker: '',
            sending: false,
            error: '',
            confirming: false,
            sent: false,
            parked: false,
            finished: false,
            flash: false,
            flashTimer: 0,
            left: 5,
            timer: 0,
        };
    },
    computed: {
        stickerList: function () {
            return this.stickers || [];
        },
        presetList: function () {
            return this.presets || [];
        },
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
        activeCodes: function () {
            var message = this.message;
            return this.presetList.filter(function (item) {
                return item.text && message.indexOf(item.text) !== -1;
            }).map(function (item) {
                return item.code;
            });
        },
        canSend: function () {
            var text = this.message.trim();
            return !this.sending && ((text !== '' && this.message.length <= 2500) || this.sticker !== '');
        },
        sendClass: function () {
            if (this.sending) {
                return 'cursor-default border border-[rgba(91,120,251,0.6)] bg-[rgba(91,120,251,0.6)] text-white';
            }
            if (!this.canSend) {
                return 'cursor-default border border-muted-soft bg-border text-muted';
            }
            return 'btn-primary cursor-pointer hover:border-[rgba(91,120,251,0.6)] hover:bg-[#a4acff] focus-visible:border-[rgba(91,120,251,0.6)] focus-visible:bg-[#a4acff]';
        },
        panelClass: function () {
            if (this.sent) {
                return 'relative w-full max-w-[630px] overflow-hidden rounded-[20px] bg-surface';
            }
            return 'relative max-h-[calc(100vh-32px)] w-full max-w-[630px] overflow-hidden rounded-[20px] bg-surface';
        },
        sentText: function () {
            var name = ((this.person && (this.person.first || this.person.name)) || '').trim();
            return this.text('BELVEB_BIRTHDAY_SENT_TEXT').replace('#NAME#', name);
        },
        timerText: function () {
            return this.text('BELVEB_BIRTHDAY_SENT_TIMER').replace('#N#', String(this.left));
        },
        confetti: function () {
            var pieces = [
                {id: 1, x: '-70px', r: '-24deg', color: 'var(--color-primary)'},
                {id: 2, x: '64px', r: '18deg', color: 'var(--color-success)'},
                {id: 3, x: '-36px', r: '40deg', color: 'var(--color-accent)'},
                {id: 4, x: '28px', r: '-36deg', color: 'var(--color-primary)'},
                {id: 5, x: '92px', r: '12deg', color: 'var(--color-success-ink)'},
                {id: 6, x: '-100px', r: '28deg', color: 'var(--color-accent)'},
            ];
            return pieces.map(function (piece) {
                return {
                    id: piece.id,
                    style: {
                        '--x': piece.x,
                        '--r': piece.r,
                        '--x-color': piece.color,
                        animationDelay: (piece.id * 40) + 'ms',
                    },
                };
            });
        },
    },
    watch: {
        sent: function (value) {
            if (!value) {
                return;
            }
            this.$nextTick(function () {
                var done = document.getElementById('birthday-sent-done');
                if (done) {
                    done.focus();
                }
            });
        },
    },
    beforeUnmount: function () {
        this.clearTimers();
    },
    methods: {
        text: function (key) {
            return BX.message(key) || '';
        },
        clearTimers: function () {
            if (this.timer) {
                clearInterval(this.timer);
                this.timer = 0;
            }
            if (this.flashTimer) {
                clearTimeout(this.flashTimer);
                this.flashTimer = 0;
            }
        },
        askCancel: function () {
            if (this.sending) {
                return;
            }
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
        onModalClose: function () {
            if (this.finished) {
                return;
            }
            if (this.sent) {
                this.finish();
                return;
            }
            if (this.sending) {
                this.parked = true;
                return;
            }
            this.$emit('close');
        },
        toggleSticker: function (code) {
            if (this.sending) {
                return;
            }
            this.sticker = this.sticker === code ? '' : code;
        },
        onPick: function (option) {
            if (this.sending || !option || !option.text) {
                return;
            }
            var text = option.text;
            var at = this.message.indexOf(text);
            if (at !== -1) {
                this.message = this.withoutPhrase(this.message, text, at);
            } else {
                var base = this.message.replace(/\s+$/, '');
                var next = base === '' ? text : (base + ' ' + text);
                if (next.length > 2500) {
                    this.flashCount();
                    return;
                }
                this.message = next;
            }
            this.focusField();
        },
        withoutPhrase: function (message, text, at) {
            var end = at + text.length;
            if (at > 0 && message.charAt(at - 1) === ' ') {
                at -= 1;
            } else if (message.charAt(end) === ' ') {
                end += 1;
            }
            return message.slice(0, at) + message.slice(end);
        },
        flashCount: function () {
            var self = this;
            this.flash = true;
            if (this.flashTimer) {
                clearTimeout(this.flashTimer);
            }
            this.flashTimer = setTimeout(function () {
                self.flash = false;
                self.flashTimer = 0;
            }, 600);
        },
        focusField: function () {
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
        onStickerKey: function (event, index) {
            if (this.sending || (event.key !== 'ArrowRight' && event.key !== 'ArrowLeft')) {
                return;
            }
            event.preventDefault();
            var next = index + (event.key === 'ArrowRight' ? 1 : -1);
            if (next < 0) {
                next = this.stickerList.length - 1;
            }
            if (next >= this.stickerList.length) {
                next = 0;
            }
            if (!this.stickerList[next]) {
                return;
            }
            this.sticker = this.stickerList[next].code;
            var button = event.currentTarget.parentNode.children[next];
            if (button) {
                button.focus();
            }
        },
        send: function () {
            if (!this.canSend) {
                return;
            }
            var self = this;
            this.sending = true;
            this.error = '';
            this.confirming = false;
            BX.ajax.runComponentAction(this.component, 'congratulate', {
                mode: 'class',
                data: {
                    userId: this.person.id,
                    message: this.message,
                    sticker: this.sticker,
                    preset: this.activeCodes[0] || '',
                },
            }).then(function () {
                self.sending = false;
                if (self.parked) {
                    self.toast('success', self.text('BELVEB_BIRTHDAY_SENT'));
                    self.$emit('done');
                    self.$emit('close');
                    return;
                }
                self.sent = true;
                self.armTimer();
            }, function (response) {
                self.sending = false;
                var error = response && response.errors && response.errors[0] ? response.errors[0] : {};
                var code = error.code || '';
                var message = error.message || self.text('BELVEB_BIRTHDAY_ERROR_INTERNAL');
                if (self.parked) {
                    self.toast('error', message);
                    self.$emit('close');
                    return;
                }
                if (code === 'already') {
                    self.toast('error', message);
                    self.$emit('done');
                    self.$emit('close');
                    return;
                }
                if (code === 'window' || code === 'recipient' || code === 'self') {
                    self.toast('error', message);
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
            if (this.finished) {
                return;
            }
            this.finished = true;
            this.clearTimers();
            this.toast('success', this.text('BELVEB_BIRTHDAY_SENT'));
            this.$emit('done');
            this.$emit('close');
        },
        toast: function (kind, message) {
            if (BX.BelvebToast && message) {
                BX.BelvebToast.show(kind, message);
            }
        },
    },
    template: '#birthday-congratulate',
});
</script>
