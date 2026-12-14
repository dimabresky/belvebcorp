<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<article
    v-for="item in items"
    :key="item.id"
    class="notify-list-card relative flex w-full items-start gap-[13px] rounded-[20px] border"
    :class="cardClass(item)"
    :data-notify-id="item.id"
    role="article"
>
    <input
        type="checkbox"
        class="mt-0.5 size-[15px] shrink-0 rounded-[3px] border border-muted-soft"
        data-notify-list-check
        :checked="isSelected(item.id)"
        :disabled="busy"
        :aria-label="text('BELVEB_NOTIFY_LIST_CHECK', { '#TITLE#': cardTitle(item) })"
        @click.stop
        @change="toggleOne(item.id, $event)"
    >
    <span
        class="flex size-[25px] shrink-0 items-center justify-center rounded-[12.5px]"
        :class="sourceClass(item)"
    >
        <img :src="typeIcon(item)" :width="typeIconSize(item)" :height="typeIconSize(item)" alt="">
    </span>
    <div
        class="min-w-0 flex-1 cursor-pointer"
        role="button"
        tabindex="0"
        @click="onCardClick($event, item)"
        @keydown.enter.prevent="onCardClick($event, item)"
        @keydown.space.prevent="onCardClick($event, item)"
    >
        <div class="flex items-center justify-between gap-4">
            <p class="min-w-0 flex-1 text-[20px] font-medium leading-[15px] text-foreground">{{ cardTitle(item) }}</p>
            <span v-if="item.isRead" class="shrink-0" :aria-label="text('BELVEB_NOTIFY_LIST_READ_MARK')">
                <img :src="icon('check')" width="25" height="25" alt="">
            </span>
            <span v-else class="mt-0.5 size-2.5 shrink-0 rounded-full bg-primary" :aria-label="text('BELVEB_NOTIFY_LIST_UNREAD_MARK')"></span>
        </div>
        <div v-if="item.type === 'meeting'" class="mt-2.5">
            <p class="text-[15px] leading-[18px] text-foreground">{{ meetingText(item) }}</p>
            <p v-if="meetingOthers(item)" class="mt-[5px] text-[15px] font-medium leading-[18px] text-heading">{{ meetingOthers(item) }}</p>
            <div class="mt-2.5 flex flex-wrap items-center gap-[15px] text-[15px] leading-[15px] text-foreground">
                <span v-if="item.view.time" class="inline-flex items-center gap-[7px]">
                    <img :src="icon('clock')" width="25" height="25" alt="">
                    {{ item.view.time }}
                </span>
                <span v-if="item.view.dateText" class="inline-flex items-center gap-[7px]">
                    <img :src="icon('calendar')" width="25" height="25" alt="">
                    {{ item.view.dateText }}
                </span>
            </div>
            <p v-if="item.view.room" class="mt-2.5 inline-flex items-center gap-[7px] text-[15px] leading-[15px] text-foreground">
                <img :src="icon('place')" width="29" height="29" alt="">
                {{ item.view.room }}
            </p>
        </div>
        <div v-else-if="item.type === 'birthday'" class="mt-2.5 flex gap-4">
            <p class="min-w-0 flex-1 text-[15px] leading-[18px] text-foreground">{{ item.view.text }}</p>
            <span v-if="item.view.stickerSrc" class="flex size-[55px] shrink-0 items-center justify-center rounded-[10px] bg-border-soft p-[7px]">
                <img :src="item.view.stickerSrc" width="40" height="40" alt="" loading="lazy">
            </span>
        </div>
        <div v-else-if="item.type === 'welcome'" class="mt-2.5">
            <p class="min-w-0 text-[15px] leading-[18px] text-foreground">{{ item.view.text }}</p>
        </div>
        <div v-else-if="item.type === 'urgent'" class="mt-2.5">
            <div
                class="notify-list-html text-[15px] leading-[18px] text-foreground"
                @click="onHtmlClick"
                v-html="item.view.html"
            ></div>
            <p class="mt-1 text-[13px] leading-[18px] text-muted">{{ urgentSource(item) }}</p>
        </div>
        <div class="mt-2.5 flex items-center justify-between gap-4 text-[13px] leading-[18px] text-muted">
            <span>{{ relativeTime(item) }}</span>
            <span>{{ absoluteTime(item) }}</span>
        </div>
    </div>
</article>
