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
<div class="period-pills" role="group" :aria-label="label">
    <button
        v-for="option in options"
        :key="option.id"
        type="button"
        class="pill"
        :class="{'pill-active': option.id === modelValue}"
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
