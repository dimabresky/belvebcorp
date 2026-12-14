<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<article
    v-for="item in group.items"
    :key="item.id"
    class="notify-bell-card relative flex gap-3 px-4 py-3"
    :class="{
        'bg-tint': !item.isRead,
        'bg-surface': item.isRead,
        'is-leaving': item.leaving,
    }"
    :data-notify-id="item.id"
    role="button"
    tabindex="0"
    @click="onCardClick($event, item)"
    @keydown.enter.prevent="onCardClick($event, item)"
    @keydown.space.prevent="onCardClick($event, item)"
>
    <span v-if="item.type === 'urgent'" class="absolute inset-y-0 left-0 w-[3px] bg-danger"></span>
    <span
        v-if="isMeetingCancelled(item)"
        class="flex size-[25px] shrink-0 items-center justify-center overflow-hidden rounded-full"
    >
        <img :src="icon('meeting-cancelled')" width="25" height="25" alt="">
    </span>
    <belveb-avatar
        v-else-if="item.type !== 'urgent' && item.view && item.view.author"
        class="shrink-0"
        :view="item.view.author.avatar || {}"
        :size="40"
    ></belveb-avatar>
    <span
        v-else
        class="flex size-10 shrink-0 items-center justify-center overflow-hidden rounded-full"
        :class="sourceClass(item)"
    >
        <img v-if="item.type === 'urgent'" :src="icon('urgent')" width="17" height="17" alt="">
        <img v-else :src="icon('calendar')" width="15" height="15" alt="">
    </span>
    <div class="min-w-0 flex-1">
        <div class="flex items-start gap-2">
            <p class="min-w-0 flex-1 text-[15px] font-medium leading-5 text-notify-title">{{ cardTitle(item) }}</p>
            <div class="flex shrink-0 gap-1">
                <button
                    v-if="!item.isRead"
                    type="button"
                    class="flex size-5 items-center justify-center rounded"
                    :disabled="isBusy(item.id)"
                    :aria-label="text('BELVEB_NOTIFY_BELL_MARK_READ')"
                    @click.stop="markRead(item)"
                >
                    <img :src="icon('read')" width="16" height="16" alt="">
                </button>
                <button
                    type="button"
                    class="flex size-5 items-center justify-center rounded"
                    :disabled="isBusy(item.id)"
                    :aria-label="text('BELVEB_NOTIFY_BELL_DELETE')"
                    @click.stop="hideItem(item)"
                >
                    <img :src="icon('trash')" width="15" height="15" alt="">
                </button>
            </div>
        </div>
        <div v-if="item.type === 'meeting'" class="mt-0.5">
            <p class="text-[13px] leading-[15px] text-foreground">{{ meetingText(item) }}</p>
            <p v-if="meetingOthers(item)" class="mt-[5px] text-[13px] font-medium leading-[15px] text-heading">{{ meetingOthers(item) }}</p>
            <div class="mt-2.5 flex flex-col gap-2.5 text-[13px] leading-[15px] text-foreground">
                <div class="flex flex-wrap items-center gap-[15px]">
                    <span v-if="item.view.time" class="inline-flex items-center gap-[7px]">
                        <img :src="icon('clock')" width="15" height="15" alt="">
                        {{ item.view.time }}
                    </span>
                    <span v-if="item.view.dateText" class="inline-flex items-center gap-[7px]">
                        <img :src="icon('calendar')" width="15" height="15" alt="">
                        {{ item.view.dateText }}
                    </span>
                </div>
                <span v-if="item.view.room" class="inline-flex items-center gap-[7px]">
                    <img :src="icon('place')" width="15" height="15" alt="">
                    {{ item.view.room }}
                </span>
            </div>
        </div>
        <div v-else-if="item.type === 'birthday'" class="mt-0.5 flex gap-[15px]">
            <p class="min-w-0 flex-1 line-clamp-3 text-[13px] leading-[15px] text-foreground">{{ item.view.text }}</p>
            <span v-if="item.view.stickerSrc" class="flex size-[55px] shrink-0 items-center justify-center rounded-[10px] bg-border-soft p-[7px]">
                <img :src="item.view.stickerSrc" width="40" height="40" alt="" loading="lazy">
            </span>
        </div>
        <div v-else-if="item.type === 'welcome'" class="mt-0.5">
            <p class="min-w-0 line-clamp-3 text-[13px] leading-[15px] text-foreground">{{ item.view.text }}</p>
        </div>
        <div v-else-if="item.type === 'urgent'" class="mt-0.5">
            <div
                class="notify-bell-html line-clamp-3 text-[13px] leading-[15px] text-foreground"
                @click="onHtmlClick"
                v-html="item.view.html"
            ></div>
            <p class="mt-1 text-[13px] leading-[15px] text-muted">{{ urgentSource(item) }}</p>
        </div>
        <p class="mt-1 text-[12px] leading-4 text-notify-meta">{{ relativeTime(item) }}</p>
    </div>
    <span v-if="!item.isRead && item.type !== 'urgent'" class="mt-1.5 size-2 shrink-0 rounded-full bg-primary"></span>
</article>
