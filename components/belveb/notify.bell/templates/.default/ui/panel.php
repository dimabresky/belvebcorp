<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<div
    v-if="open"
    id="notify-bell-panel"
    class="absolute top-[calc(100%+8px)] right-0 z-30 flex min-h-[min(394px,calc(100vh-16px))] max-h-[min(463px,calc(100vh-16px))] w-[400px] max-w-[calc(100vw-16px)] flex-col overflow-hidden rounded-[20px] bg-surface shadow-[0_8px_24px_rgba(13,12,84,0.12)]"
    data-notify-bell-panel
    role="dialog"
    aria-labelledby="notify-bell-title"
>
    <div class="flex shrink-0 items-start gap-[9px] px-[22px] pt-[21px] pr-[15px]">
        <div class="flex min-w-0 flex-1 items-end gap-[9px] pt-0.5">
            <h2 id="notify-bell-title" class="text-[20px] font-medium leading-[22px] text-heading" tabindex="-1">{{ text('BELVEB_NOTIFY_BELL_TITLE') }}</h2>
            <span
                v-if="unread > 0 && panelStatus !== 'empty'"
                class="inline-flex h-[25px] min-w-[25px] items-center justify-center rounded-[12.5px] bg-tint px-[7px] text-[18px] font-medium leading-5 text-primary"
            >{{ unread }}</span>
        </div>
        <button
            v-if="unread > 0 && panelStatus !== 'empty'"
            type="button"
            class="shrink-0 pt-1 text-[15px] leading-[17px] text-primary"
            :disabled="busyAll"
            @click="readAll"
        >{{ text('BELVEB_NOTIFY_BELL_READ_ALL') }}</button>
        <button
            type="button"
            class="flex size-[35px] shrink-0 items-center justify-center rounded-full bg-tint"
            :aria-label="text('BELVEB_NOTIFY_BELL_CLOSE')"
            @click="close(true)"
        >
            <img :src="icon('close')" width="21" height="21" alt="">
        </button>
    </div>
    <div class="mt-[13px] flex shrink-0 items-center gap-[15px] px-[22px] pb-3">
        <button
            type="button"
            class="h-[25px] rounded-[30px] px-3 text-[15px] leading-[17px]"
            :class="tab === 'all' ? 'bg-tint font-medium text-primary' : 'font-normal text-muted'"
            @click="setTab('all')"
        >{{ text('BELVEB_NOTIFY_BELL_TAB_ALL') }}</button>
        <button
            type="button"
            class="h-[25px] rounded-[30px] px-3 text-[15px] leading-[17px]"
            :class="tab === 'unread' ? 'bg-tint font-medium text-primary' : 'font-normal text-muted'"
            @click="setTab('unread')"
        >{{ text('BELVEB_NOTIFY_BELL_TAB_UNREAD') }}</button>
    </div>
    <div class="flex min-h-0 flex-1 flex-col overflow-y-auto" ref="feed">
        <?php include __DIR__ . '/states.php'; ?>
        <div v-if="panelStatus === 'list'" class="pb-1">
            <section v-for="group in groups" :key="group.key">
                <h3 class="px-[22px] py-2 text-[15px] font-medium leading-[17px] text-muted">{{ group.title }}</h3>
                <transition-group name="notify-bell-list" tag="div">
                    <?php include __DIR__ . '/card.php'; ?>
                </transition-group>
            </section>
            <div v-if="loadingMore" class="flex justify-center py-3">
                <span class="notify-bell-spinner" aria-hidden="true"></span>
            </div>
            <p v-else-if="moreError" class="px-[22px] py-3 text-center text-[13px] leading-[15px] text-muted">
                {{ text('BELVEB_NOTIFY_BELL_MORE_ERROR') }}
                ·
                <button type="button" class="text-primary" @click="loadMore">{{ text('BELVEB_NOTIFY_BELL_MORE_RETRY') }}</button>
            </p>
            <p v-else-if="atLimit" class="px-[22px] py-3 text-center">
                <a class="text-[15px] font-medium text-primary" :href="listHref" data-notify-bell-all>{{ text('BELVEB_NOTIFY_BELL_ALL') }}</a>
            </p>
            <div v-if="canObserveMore" ref="sentinel" class="h-px"></div>
        </div>
    </div>
    <div class="shrink-0 border-t border-border py-3.5 text-center">
        <a class="text-[20px] font-medium leading-[22px] text-primary" :href="listHref" data-notify-bell-all>{{ text('BELVEB_NOTIFY_BELL_ALL') }}</a>
    </div>
</div>
