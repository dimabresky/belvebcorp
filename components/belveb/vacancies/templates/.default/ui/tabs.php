<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="vacancies-tabs">
    <div class="mt-8 inline-flex items-end border-b border-muted-soft" role="tablist" :aria-label="text('BELVEB_VACANCIES_TABS_LABEL')">
        <a
            :href="centralHref"
            role="tab"
            class="-mb-px border-b-[3px] px-[43px] text-center text-[25px] font-bold leading-[43px] whitespace-nowrap"
            :class="tab === 'central' ? 'border-primary text-foreground' : 'border-transparent text-muted'"
            :aria-selected="tab === 'central' ? 'true' : 'false'"
            @click="onClick($event, 'central')"
        >
            {{ text('BELVEB_VACANCIES_TAB_CENTRAL') }}
        </a>
        <a
            :href="serviceHref"
            role="tab"
            class="-mb-px border-b-[3px] px-[43px] text-center text-[25px] font-bold leading-[43px] whitespace-nowrap"
            :class="tab === 'service' ? 'border-primary text-foreground' : 'border-transparent text-muted'"
            :aria-selected="tab === 'service' ? 'true' : 'false'"
            @click="onClick($event, 'service')"
        >
            {{ text('BELVEB_VACANCIES_TAB_SERVICE') }}
        </a>
    </div>
</template>
