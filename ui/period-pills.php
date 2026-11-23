<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

if (defined('BELVEB_PERIOD_PILLS_UI')) {
    return;
}

define('BELVEB_PERIOD_PILLS_UI', true);
?>
<template id="ui-period-pills">
<div class="flex items-center gap-2" role="group" :aria-label="label">
    <button
        v-for="option in options"
        :key="option.id"
        type="button"
        class="h-[55px] rounded-full px-5 text-[15px] font-medium"
        :class="option.id === modelValue ? 'bg-primary text-white' : 'bg-tint text-muted'"
        :aria-pressed="option.id === modelValue ? 'true' : 'false'"
        @click="$emit('update:modelValue', option.id)"
    >{{ option.label }}</button>
</div>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('ui-period-pills', {
    props: {
        options: {type: Array, default: function () { return []; }},
        modelValue: {type: String, default: ''},
        label: {type: String, default: ''},
    },
    emits: ['update:modelValue'],
    template: '#ui-period-pills',
});
</script>
