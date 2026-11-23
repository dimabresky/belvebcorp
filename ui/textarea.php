<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

if (defined('BELVEB_TEXTAREA_UI')) {
    return;
}

define('BELVEB_TEXTAREA_UI', true);
?>
<template id="ui-textarea">
<div class="relative">
    <textarea
        :id="id"
        :rows="rows"
        :maxlength="capped ? max : undefined"
        :placeholder="placeholder"
        :value="modelValue"
        :disabled="disabled"
        class="w-full resize-none rounded-[12px] border px-3 pt-3 pb-7 text-[15px] text-foreground outline-none focus:border-primary disabled:cursor-default disabled:bg-canvas"
        :class="over ? 'border-danger' : 'border-border'"
        @input="onInput"
    ></textarea>
    <span class="pointer-events-none absolute right-3 bottom-2 text-[13px]" :class="countClass" :style="countStyle">{{ length }}/{{ max }}</span>
</div>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('ui-textarea', {
    props: {
        modelValue: {type: String, default: ''},
        max: {type: Number, default: 2500},
        rows: {type: Number, default: 5},
        placeholder: {type: String, default: ''},
        id: {type: String, default: ''},
        disabled: {type: Boolean, default: false},
        flash: {type: Boolean, default: false},
        capped: {type: Boolean, default: true},
        warnAt: {type: Number, default: 0},
    },
    emits: ['update:modelValue'],
    computed: {
        length: function () {
            return Array.from(this.modelValue || '').length;
        },
        over: function () {
            return this.length > this.max;
        },
        countClass: function () {
            if (this.flash) {
                return 'belveb-count-flash';
            }
            if (this.over) {
                return 'text-toast-error';
            }
            return 'text-muted-soft';
        },
        countStyle: function () {
            if (this.flash || this.over || this.warnAt < 1 || this.length < this.warnAt) {
                return null;
            }
            // shortcut: built CSS has no warning text color, upgrade when a warning utility exists
            return {color: 'var(--color-notify-birthday)'};
        },
    },
    methods: {
        onInput: function (event) {
            if (this.disabled) {
                return;
            }
            this.$emit('update:modelValue', event.target.value);
        },
    },
    template: '#ui-textarea',
});
</script>
