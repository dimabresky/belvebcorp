<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<div class="relative">
    <div class="flex items-center gap-10 text-[25px] font-medium leading-[20px] tracking-[-0.8px] text-heading" role="tablist">
        <button
            id="events-title"
            class="text-heading"
            type="button"
            role="tab"
            aria-controls="home-events-panel-events"
            :aria-selected="tab === 'events' ? 'true' : 'false'"
            @click="tab = 'events'"
        >{{ text('BELVEB_HOME_EVENTS_TAB_EVENTS') }}</button>
    </div>
    <div class="mt-[9px] h-px bg-border">
        <span class="block h-0.5 w-[118px] bg-accent"></span>
    </div>
</div>
