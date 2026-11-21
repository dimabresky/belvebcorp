<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="vacancies-tabs">
    <div class="mt-8 flex gap-8 border-b border-muted-soft" role="tablist" :aria-label="text('BELVEB_VACANCIES_TABS_LABEL')">
        <a
            :href="centralHref"
            role="tab"
            class="relative pb-3 text-[20px] leading-6"
            :class="tab === 'central' ? 'font-medium text-foreground' : 'text-muted'"
            :aria-selected="tab === 'central' ? 'true' : 'false'"
            @click="onClick($event, 'central')"
        >
            {{ text('BELVEB_VACANCIES_TAB_CENTRAL') }}
            <span v-if="tab === 'central'" class="absolute inset-x-0 -bottom-px h-[2px] bg-primary"></span>
        </a>
        <a
            :href="serviceHref"
            role="tab"
            class="relative pb-3 text-[20px] leading-6"
            :class="tab === 'service' ? 'font-medium text-foreground' : 'text-muted'"
            :aria-selected="tab === 'service' ? 'true' : 'false'"
            @click="onClick($event, 'service')"
        >
            {{ text('BELVEB_VACANCIES_TAB_SERVICE') }}
            <span v-if="tab === 'service'" class="absolute inset-x-0 -bottom-px h-[2px] bg-primary"></span>
        </a>
    </div>
</template>
