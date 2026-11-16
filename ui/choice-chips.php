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
<div class="flex flex-wrap gap-2.5" role="radiogroup" :aria-label="label">
    <button
        v-for="(option, index) in options"
        :key="option.code"
        type="button"
        role="radio"
        class="inline-flex h-[39px] cursor-pointer items-center rounded-full border px-4 text-[15px]"
        :class="option.code === modelValue ? 'border-[#abb7fc] bg-[#c3ccff] text-heading' : 'border-border text-muted-strong'"
        :aria-checked="option.code === modelValue ? 'true' : 'false'"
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
        label: {type: String, default: ''},
    },
    emits: ['update:modelValue', 'pick'],
    methods: {
        pick: function (option) {
            this.$emit('update:modelValue', option.code);
            this.$emit('pick', option);
        },
        onKey: function (event, index) {
            if (event.key !== 'ArrowRight' && event.key !== 'ArrowLeft') {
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
            if (this.options[next]) {
                this.pick(this.options[next]);
                var button = event.currentTarget.parentNode.children[next];
                if (button) {
                    button.focus();
                }
            }
        },
    },
    template: '#ui-choice-chips',
});
</script>
