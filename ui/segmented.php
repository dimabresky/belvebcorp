<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

if (defined('BELVEB_SEGMENTED_UI')) {
    return;
}

define('BELVEB_SEGMENTED_UI', true);
?>
<template id="ui-segmented">
<div class="inline-flex items-center rounded-full bg-border/60 p-1" role="tablist" :aria-label="label">
    <button
        v-for="(option, index) in options"
        :key="option.id"
        type="button"
        role="tab"
        class="inline-flex h-8 items-center rounded-full px-4 text-[15px] font-medium"
        :class="option.id === modelValue ? 'bg-surface text-foreground' : 'text-muted'"
        :aria-selected="option.id === modelValue ? 'true' : 'false'"
        @click="$emit('update:modelValue', option.id)"
        @keydown="onKey($event, index)"
    >{{ option.label }}<span v-if="option.count !== undefined && option.count !== null" class="text-muted">&nbsp;({{ option.count }})</span></button>
</div>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('ui-segmented', {
    props: {
        options: {type: Array, default: function () { return []; }},
        modelValue: {type: String, default: ''},
        label: {type: String, default: ''},
    },
    emits: ['update:modelValue'],
    methods: {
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
            var option = this.options[next];
            if (!option) {
                return;
            }
            this.$emit('update:modelValue', option.id);
            var button = event.currentTarget.parentNode.children[next];
            if (button) {
                button.focus();
            }
        },
    },
    template: '#ui-segmented',
});
</script>
