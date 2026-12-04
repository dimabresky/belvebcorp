<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="vacancies-tabs">
    <div class="vacancies-tabs" role="tablist" :aria-label="text('BELVEB_VACANCIES_TABS_LABEL')">
        <a
            :href="centralHref"
            role="tab"
            class="vacancies-tab"
            :class="{'is-current': tab === 'central'}"
            :aria-selected="tab === 'central' ? 'true' : 'false'"
            @click="onClick($event, 'central')"
        >
            {{ text('BELVEB_VACANCIES_TAB_CENTRAL') }}
        </a>
        <a
            :href="serviceHref"
            role="tab"
            class="vacancies-tab"
            :class="{'is-current': tab === 'service'}"
            :aria-selected="tab === 'service' ? 'true' : 'false'"
            @click="onClick($event, 'service')"
        >
            {{ text('BELVEB_VACANCIES_TAB_SERVICE') }}
        </a>
    </div>
</template>
