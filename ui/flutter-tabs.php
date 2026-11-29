<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="flutter-tabs">
<div class="mt-[30px] inline-flex items-end gap-[46px] border-b border-border" role="tablist">
    <a
        v-for="tab in tabs"
        :key="tab.id"
        class="-mb-px border-b-[3px] pb-0 text-center text-[30px] font-bold leading-[43px]"
        :class="tab.id === active ? 'border-primary text-foreground' : 'border-transparent text-muted'"
        :href="tab.href"
        role="tab"
        :aria-selected="tab.id === active ? 'true' : 'false'"
    >{{ tab.label }}</a>
</div>
</template>
<script data-skip-moving="true">
BX.Vue3.BitrixVue.mutableComponent('flutter-tabs', {
    props: {
        tabs: {type: Array, required: true},
        active: {type: String, required: true},
    },
    template: '#flutter-tabs',
});
</script>
