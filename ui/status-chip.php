<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

if (defined('BELVEB_STATUS_CHIP_UI')) {
    return;
}

define('BELVEB_STATUS_CHIP_UI', true);
?>
<template id="ui-status-chip">
<span
    class="inline-flex h-[35px] items-center gap-2 rounded-[5px] px-3 text-[15px] font-medium"
    :class="kind === 'success' ? 'bg-success-soft text-success-ink' : 'bg-tint text-heading'"
>
    <span v-if="icon === 'party'" class="ui-status-chip__party" aria-hidden="true"></span>
    <slot></slot>
</span>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('ui-status-chip', {
    props: {
        kind: {type: String, default: 'info'},
        icon: {type: String, default: ''},
    },
    template: '#ui-status-chip',
});
</script>
