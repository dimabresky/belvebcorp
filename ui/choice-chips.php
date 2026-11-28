<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

if (defined('BELVEB_CHOICE_CHIPS_UI')) {
    return;
}

define('BELVEB_CHOICE_CHIPS_UI', true);
?>
<template id="ui-choice-chips">
<div class="flex flex-wrap gap-2.5" :role="multiple ? 'group' : 'radiogroup'" :aria-label="label">
    <button
        v-for="(option, index) in options"
        :key="option.code"
        type="button"
        :role="multiple ? 'button' : 'radio'"
        class="ui-choice-chip inline-flex h-[39px] cursor-pointer items-center rounded-full border px-4 text-[15px] disabled:cursor-default disabled:opacity-60"
        :class="chipClass(option)"
        :aria-checked="multiple ? undefined : (chosen(option) ? 'true' : 'false')"
        :aria-pressed="multiple ? (chosen(option) ? 'true' : 'false') : undefined"
        :disabled="disabled"
        @click="pick(option)"
        @keydown="onKey($event, index)"
    >{{ option.label }}</button>
</div>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('ui-choice-chips', {
    props: {
        options: {type: Array, default: function () { return []; }},
        modelValue: {type: String, default: ''},
        activeCodes: {type: Array, default: function () { return []; }},
        multiple: {type: Boolean, default: false},
        disabled: {type: Boolean, default: false},
        label: {type: String, default: ''},
        tone: {type: String, default: ''},
    },
    emits: ['update:modelValue', 'pick'],
    methods: {
        chosen: function (option) {
            if (this.multiple) {
                return this.activeCodes.indexOf(option.code) !== -1;
            }
            return option.code === this.modelValue;
        },
        chipClass: function (option) {
            if (!this.chosen(option)) {
                return 'border-border text-muted-strong';
            }
            if (this.tone === 'solid') {
                return 'border-primary bg-primary text-white';
            }
            return 'border-[#abb7fc] bg-[#c3ccff] text-heading';
        },
        pick: function (option) {
            if (this.disabled) {
                return;
            }
            if (!this.multiple) {
                this.$emit('update:modelValue', option.code);
            }
            this.$emit('pick', option);
        },
        onKey: function (event, index) {
            if (this.disabled || (event.key !== 'ArrowRight' && event.key !== 'ArrowLeft')) {
                return;
            }
            event.preventDefault();
            var step = event.key === 'ArrowRight' ? 1 : -1;
            var next = index + step;
            if (next < 0) {
                next = this.options.length - 1;
            }
            if (next >= this.options.length) {
                next = 0;
            }
            var button = event.currentTarget.parentNode.children[next];
            if (!this.options[next]) {
                return;
            }
            if (!this.multiple) {
                this.pick(this.options[next]);
            }
            if (button) {
                button.focus();
            }
        },
    },
    template: '#ui-choice-chips',
});
</script>
