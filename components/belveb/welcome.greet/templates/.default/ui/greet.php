<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="welcome-greet">
<ui-modal :panel-class="panelClass" :labelled-by="sent ? 'welcome-sent-title' : 'welcome-greet-title'" :initial-focus="sent ? '#welcome-sent-done' : '#welcome-greet-text'" @close="onModalClose">
    <button type="button" class="absolute top-8 right-8 z-20 flex size-11 cursor-pointer items-center justify-center rounded-full bg-tint" :aria-label="text('BELVEB_WELCOME_MODAL_CLOSE')" @click="onModalClose">
        <img :src="cross" width="16" height="16" alt="">
    </button>
    <div v-if="!sent" class="max-h-[calc(100vh-32px)] overflow-y-auto p-8" :inert="confirming ? true : undefined">
        <div class="flex items-start justify-between gap-4">
            <h2 id="welcome-greet-title" class="pr-12 text-[30px] font-bold text-heading">{{ title }}</h2>
            <span class="size-11 shrink-0" aria-hidden="true"></span>
        </div>
        <div class="mt-6 flex items-center gap-5 rounded-[16px] bg-tint p-4">
            <belveb-avatar-frame :view="person.avatar || {}" :size="80"></belveb-avatar-frame>
            <div class="min-w-0">
                <p class="text-[20px] font-bold text-foreground">{{ person.name }}</p>
                <p v-if="person.position" class="mt-1 text-[15px] text-muted">{{ person.position }}</p>
                <p v-if="person.department" class="mt-1 text-[15px] text-heading">{{ person.department }}</p>
            </div>
        </div>
        <p class="mt-6 text-[15px] leading-5 text-muted">{{ text('BELVEB_WELCOME_HINT') }}</p>
        <ui-textarea id="welcome-greet-text" class="mt-4" :model-value="message" :max="2500" :warn-at="2300" :capped="false" :rows="5" :disabled="sending" :placeholder="text('BELVEB_WELCOME_PLACEHOLDER')" @update:model-value="message = $event"></ui-textarea>
        <p v-if="over" class="mt-2 text-[15px] text-toast-error" role="alert">{{ text('BELVEB_WELCOME_TOO_LONG') }}</p>
        <p class="mt-6 text-[15px] font-medium text-heading">{{ text('BELVEB_WELCOME_PRESETS') }}</p>
        <ui-choice-chips class="welcome-presets mt-3" multiple :options="presetList" :active-codes="activeCodes" :disabled="sending" :label="text('BELVEB_WELCOME_PRESETS')" @pick="onPick"></ui-choice-chips>
        <div class="mt-8 flex items-center gap-4">
            <button type="button" class="btn h-[65px] w-[217px] cursor-pointer rounded-[10px] border border-muted-soft bg-border text-[20px] font-medium text-muted" :disabled="sending" @click="onModalClose">{{ text('BELVEB_WELCOME_CANCEL') }}</button>
            <button type="button" class="btn h-[65px] flex-1 gap-2.5 rounded-[10px] text-[20px] font-medium" :class="sendClass" :disabled="!canPress" @click="send">
                <span v-if="sending" class="welcome-spin" aria-hidden="true"></span>
                {{ sending ? text('BELVEB_WELCOME_SENDING') : text('BELVEB_WELCOME_SEND') }}
            </button>
        </div>
        <p v-if="error && !over" class="mt-3 text-[15px] text-toast-error" role="alert" aria-live="polite">{{ error }}</p>
    </div>
    <div v-else class="relative flex flex-col items-center px-8 pt-16 pb-8 text-center">
        <div class="flex size-[155px] items-center justify-center rounded-full bg-tint">
            <img :src="sentIcon" width="85" height="85" alt="">
        </div>
        <h2 id="welcome-sent-title" class="mt-[15px] text-[30px] font-bold leading-8 text-heading">{{ text('BELVEB_WELCOME_SENT') }}</h2>
        <p class="mt-[15px] max-w-[447px] text-[25px] leading-[27px] text-foreground">{{ person.name }}</p>
        <button id="welcome-sent-done" type="button" class="btn btn-primary mt-6 h-[65px] w-[288px] cursor-pointer rounded-[10px] text-[20px] font-medium" @click="finish">{{ text('BELVEB_WELCOME_SENT_DONE') }}</button>
        <p class="mt-6 text-[18px] leading-[27px] text-muted">{{ timerText }}</p>
    </div>
    <div v-if="confirming && !sent" class="absolute inset-0 z-10 flex items-center justify-center bg-heading/20 p-4 backdrop-blur-sm" @click.self="dismissConfirm">
        <div class="w-max max-w-full rounded-[20px] bg-surface px-7 pb-7 pt-[17px]" role="dialog" aria-modal="true" aria-labelledby="welcome-discard-title" @click.stop>
            <div class="max-w-[324px]">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex size-[50px] shrink-0 items-center justify-center rounded-[10px] bg-[#ffd9dd]">
                        <img :src="cancelIcon" width="30" height="30" alt="">
                    </div>
                    <button type="button" class="flex size-[30px] shrink-0 cursor-pointer items-center justify-center rounded-full bg-tint" :aria-label="text('BELVEB_WELCOME_DISCARD_BACK')" @click="dismissConfirm">
                        <img :src="cross" width="18" height="18" alt="">
                    </button>
                </div>
                <h2 id="welcome-discard-title" class="mt-[15px] text-[20px] font-bold leading-[22px] text-heading">{{ text('BELVEB_WELCOME_DISCARD_TITLE') }}</h2>
            </div>
            <div class="mt-[15px] flex items-center gap-2.5">
                <button id="welcome-greet-back" type="button" class="btn h-10 shrink-0 cursor-pointer whitespace-nowrap rounded-[10px] bg-border px-4 text-[15px] font-normal leading-4 text-muted" @click="dismissConfirm">{{ text('BELVEB_WELCOME_DISCARD_BACK') }}</button>
                <button type="button" class="btn h-10 shrink-0 cursor-pointer whitespace-nowrap rounded-[10px] bg-[#eb4254] px-7 text-[15px] font-normal leading-4 text-white" @click="discard">{{ text('BELVEB_WELCOME_MODAL_CLOSE') }}</button>
            </div>
        </div>
    </div>
</ui-modal>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('welcome-greet', {
    props: {
        person: {type: Object, required: true},
        presets: {type: Array, default: function () {
            var config = BX.BelvebWelcome && BX.BelvebWelcome.config;
            return (config && config.presets) || [];
        }},
        component: {type: String, default: function () {
            var config = BX.BelvebWelcome && BX.BelvebWelcome.config;
            return (config && config.component) || 'belveb:welcome.greet';
        }},
    },
    emits: ['close', 'done', 'already'],
    data: function () {
        return {
            message: '',
            sending: false,
            error: '',
            confirming: false,
            sent: false,
            finished: false,
            timer: 0,
            left: 4,
        };
    },
    computed: {
        presetList: function () {
            return this.presets || [];
        },
        cross: function () {
            return BX.message('BELVEB_WELCOME_CROSS') || '';
        },
        cancelIcon: function () {
            return BX.message('BELVEB_WELCOME_CANCEL_ICON') || '';
        },
        sentIcon: function () {
            return BX.message('BELVEB_WELCOME_SENT_ICON') || '';
        },
        title: function () {
            var name = ((this.person && this.person.name) || '').trim();
            return this.text('BELVEB_WELCOME_MODAL_TITLE').replace('#NAME#', name);
        },
        activeCodes: function () {
            var message = this.message;
            return this.presetList.filter(function (item) {
                return item.text && message === item.text;
            }).map(function (item) {
                return item.code;
            });
        },
        over: function () {
            return this.chars(this.message) > 2500;
        },
        canPress: function () {
            return !this.sending && this.message.trim() !== '';
        },
        sendClass: function () {
            if (this.sending) {
                return 'cursor-pointer border border-[rgba(91,120,251,0.6)] bg-[rgba(91,120,251,0.6)] text-white';
            }
            if (!this.canPress) {
                return 'cursor-pointer border border-muted-soft bg-border text-muted';
            }
            return 'btn-primary cursor-pointer hover:border-[rgba(91,120,251,0.6)] hover:bg-[#a4acff] focus-visible:border-[rgba(91,120,251,0.6)] focus-visible:bg-[#a4acff]';
        },
        panelClass: function () {
            return 'welcome-panel relative max-h-[calc(100vh-32px)] w-full max-w-[630px] overflow-hidden rounded-[20px] bg-surface';
        },
        timerText: function () {
            return this.text('BELVEB_WELCOME_SENT_TIMER').replace('#N#', String(this.left));
        },
    },
    beforeUnmount: function () {
        this.clearTimers();
    },
    methods: {
        chars: function (value) {
            return Array.from(value || '').length;
        },
        text: function (key) {
            return BX.message(key) || '';
        },
        clearTimers: function () {
            if (this.timer) {
                clearInterval(this.timer);
                this.timer = 0;
            }
        },
        askCancel: function () {
            if (this.sending) {
                return;
            }
            this.confirming = true;
            this.$nextTick(function () {
                var back = document.getElementById('welcome-greet-back');
                if (back) {
                    back.focus();
                }
            });
        },
        dismissConfirm: function () {
            this.confirming = false;
        },
        onModalClose: function () {
            if (this.finished || this.sending) {
                return;
            }
            if (this.sent) {
                this.finish();
                return;
            }
            if (this.confirming) {
                this.dismissConfirm();
                return;
            }
            if (this.message.trim() !== '') {
                this.askCancel();
                return;
            }
            this.$emit('close');
        },
        discard: function () {
            this.message = '';
            this.confirming = false;
            this.$emit('close');
        },
        onPick: function (option) {
            if (this.sending || !option || !option.text) {
                return;
            }
            var text = option.text;
            var trimmed = this.message.trim();
            var presets = this.presetList.map(function (item) {
                return item.text;
            });
            if (trimmed === '' || presets.indexOf(trimmed) !== -1) {
                this.message = text;
            } else {
                this.message = this.message.replace(/\s+$/, '') + ' ' + text;
            }
            this.focusField();
        },
        focusField: function () {
            this.$nextTick(function () {
                var field = document.getElementById('welcome-greet-text');
                if (!field) {
                    return;
                }
                field.focus();
                var end = field.value.length;
                field.setSelectionRange(end, end);
            });
        },
        send: function () {
            if (this.sending || this.message.trim() === '') {
                return;
            }
            if (this.chars(this.message) > 2500) {
                this.error = this.text('BELVEB_WELCOME_TOO_LONG');
                return;
            }
            var self = this;
            var settled = false;
            this.sending = true;
            this.error = '';
            this.confirming = false;
            var timer = setTimeout(function () {
                if (settled) {
                    return;
                }
                settled = true;
                self.sending = false;
                self.error = self.text('BELVEB_WELCOME_ERROR_INTERNAL');
            }, 15000);
            BX.ajax.runComponentAction(this.component, 'send', {
                mode: 'class',
                data: {
                    userId: this.person.id,
                    message: this.message,
                },
            }).then(function () {
                if (settled) {
                    return;
                }
                settled = true;
                clearTimeout(timer);
                self.sending = false;
                self.sent = true;
                self.armTimer();
            }, function (response) {
                if (settled) {
                    return;
                }
                settled = true;
                clearTimeout(timer);
                self.sending = false;
                var error = response && response.errors && response.errors[0] ? response.errors[0] : {};
                var code = error.code || '';
                var text = error.message || self.text('BELVEB_WELCOME_ERROR_INTERNAL');
                if (code === 'already') {
                    if (BX.BelvebToast) {
                        BX.BelvebToast.show('error', text);
                    }
                    self.$emit('already', self.person);
                    self.$emit('close');
                    return;
                }
                self.error = text;
            });
        },
        armTimer: function () {
            var self = this;
            this.left = 4;
            this.clearTimers();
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
            this.$emit('done', this.person);
            this.$emit('close');
        },
    },
    template: '#welcome-greet',
});
</script>
