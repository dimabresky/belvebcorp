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
        :maxlength="max"
        :placeholder="placeholder"
        :value="modelValue"
        class="w-full resize-none rounded-[12px] border border-border px-3 pt-3 pb-7 text-[15px] text-foreground outline-none focus:border-primary"
        @input="onInput"
    ></textarea>
    <span class="pointer-events-none absolute right-3 bottom-2 text-[13px] text-muted-soft">{{ length }}/{{ max }}</span>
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
    },
    emits: ['update:modelValue'],
    computed: {
        length: function () {
            return (this.modelValue || '').length;
        },
    },
    methods: {
        onInput: function (event) {
            this.$emit('update:modelValue', event.target.value);
        },
    },
    template: '#ui-textarea',
});
</script>
