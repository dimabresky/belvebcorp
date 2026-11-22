<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="departments-tabs">
    <div class="mt-5 flex border-b border-muted-soft" role="tablist" :aria-label="text('BELVEB_DEPARTMENTS_TABS_LABEL')">
        <a
            v-for="(item, index) in items"
            :key="item.code"
            :href="item.href"
            role="tab"
            class="-mb-px border-b-2 px-4 py-2 text-[16px] font-bold leading-5 whitespace-nowrap"
            :class="tab === item.code ? 'border-primary text-foreground' : 'border-transparent text-muted'"
            :aria-selected="tab === item.code ? 'true' : 'false'"
            @click="onClick($event, item.code)"
            @keydown="onKey($event, index)"
        >{{ text(item.message) }}</a>
    </div>
</template>
