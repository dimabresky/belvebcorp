<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<nav v-if="tabs.length" class="flex flex-wrap gap-2.5" role="tablist" :aria-label="text('BELVEB_AWARDS_TABS_LABEL')">
    <a
        v-for="t in tabs"
        :key="t.code"
        :href="t.url"
        role="tab"
        class="pill"
        :class="{'pill-active': t.code === tab}"
        :aria-selected="t.code === tab ? 'true' : 'false'"
        @click="onTabClick($event, t.code)"
    >{{ t.name }}</a>
</nav>
