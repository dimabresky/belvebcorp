<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<ul v-if="tab === 'events' && status === 'ready'" id="home-events-panel-events" class="mt-5 flex flex-col gap-5" role="tabpanel" aria-labelledby="events-title">
    <li v-for="row in rows" :key="row.id">
        <a v-if="row.href" class="home-events__row flex items-center gap-[10px] rounded-sm outline-none hover:bg-border-soft focus-visible:bg-border-soft" :href="row.href">
            <span class="inline-flex size-[30px] shrink-0 items-center justify-center rounded-sm bg-border-soft">
                <img :src="row.icon" :width="row.width" :height="row.height" alt="">
            </span>
            <span class="min-w-0 flex-1 text-[18px] font-medium leading-5 tracking-[-0.18px] text-heading">{{ row.title }}</span>
            <span class="shrink-0 text-[15px] font-medium leading-5 tracking-[-0.18px] text-accent">{{ row.meta }}</span>
        </a>
        <div v-else class="flex items-center gap-[10px]">
            <span class="inline-flex size-[30px] shrink-0 items-center justify-center rounded-sm bg-border-soft">
                <img :src="row.icon" :width="row.width" :height="row.height" alt="">
            </span>
            <span class="min-w-0 flex-1 text-[18px] font-medium leading-5 tracking-[-0.18px] text-heading">{{ row.title }}</span>
            <span class="shrink-0 text-[15px] font-medium leading-5 tracking-[-0.18px] text-accent">{{ row.meta }}</span>
        </div>
    </li>
</ul>
