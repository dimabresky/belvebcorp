<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<div class="relative">
    <div class="flex items-center gap-10 text-[25px] font-medium leading-[20px] tracking-[-0.8px] text-heading" role="tablist">
        <button
            id="events-title"
            ref="tabEvents"
            class="home-events__tab text-heading"
            type="button"
            role="tab"
            aria-controls="home-events-panel-events"
            :aria-selected="tab === 'events' ? 'true' : 'false'"
            @click="tab = 'events'"
        >{{ text('BELVEB_HOME_EVENTS_TAB_EVENTS') }}</button>
        <button
            id="home-events-tab-calendar"
            ref="tabCalendar"
            class="home-events__tab text-heading"
            type="button"
            role="tab"
            aria-controls="home-events-panel-calendar"
            :aria-selected="tab === 'calendar' ? 'true' : 'false'"
            @click="tab = 'calendar'"
        >{{ text('BELVEB_HOME_EVENTS_TAB_CALENDAR') }}</button>
    </div>
    <div class="relative mt-[9px] h-px bg-border">
        <span class="home-events__indicator" :style="indicatorStyle"></span>
    </div>
</div>
