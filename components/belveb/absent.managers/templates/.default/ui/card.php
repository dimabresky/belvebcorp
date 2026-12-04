<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="absent-card">
    <article
        class="absent-card rounded-[20px] bg-surface p-6"
        :class="{'is-expandable': item.substitute}"
        @click="item.substitute && $emit('toggle', item.id)"
    >
        <div class="flex items-start gap-5">
            <belveb-avatar class="shrink-0" :view="person.avatar || {}" :size="72"></belveb-avatar>
            <div class="min-w-0 flex-1">
                <a
                    v-if="person.url"
                    class="text-[18px] font-bold leading-6 text-foreground hover:text-primary"
                    :href="person.url"
                    @click.stop
                >{{ person.name }}</a>
                <p v-else class="text-[18px] font-bold leading-6 text-foreground">{{ person.name }}</p>
                <p v-if="person.position" class="mt-1 text-[14px] leading-5 text-muted">{{ person.position }}</p>
                <p v-if="person.department" class="mt-0.5 text-[14px] leading-5 text-heading">{{ person.department }}</p>
                <p class="mt-3 flex flex-wrap items-center gap-2 text-[14px] leading-5 text-muted">
                    <img :src="calendarIcon" width="18" height="18" alt="">
                    <span>{{ item.periodLabel }}</span>
                    <template v-if="item.caption">
                        <span aria-hidden="true">•</span>
                        <span>{{ item.caption }}</span>
                    </template>
                </p>
                <p class="mt-2 text-[14px] leading-5">
                    <template v-if="item.substitute">
                        <span class="text-muted">{{ text('BELVEB_ABSENT_SUBSTITUTES') }}</span>
                        {{ ' ' }}
                        <a class="font-medium text-primary" :href="item.substitute.url || undefined" @click.stop>{{ item.substitute.shortName }}</a>
                    </template>
                    <span v-else class="text-muted">{{ text('BELVEB_ABSENT_NO_SUBSTITUTE') }}</span>
                </p>
            </div>
            <div class="flex shrink-0 items-center gap-3">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-tint px-3 py-1.5 text-[13px] leading-4 text-primary">
                    <img :src="images + typeIcon" width="16" height="16" alt="">
                    {{ item.typeLabel }}
                </span>
                <button
                    v-if="item.substitute"
                    type="button"
                    class="absent-more inline-flex size-9 items-center justify-center rounded-full border bg-surface"
                    :class="{'is-open': open}"
                    :aria-expanded="open ? 'true' : 'false'"
                    :aria-label="text('BELVEB_ABSENT_EXPAND')"
                    @click.stop="$emit('toggle', item.id)"
                >
                    <img :src="images + 'icon-chevron-down.svg'" width="16" height="16" alt="">
                </button>
            </div>
        </div>
        <transition
            name="absent-panel"
            @enter="onPanelEnter"
            @after-enter="onPanelAfter"
            @leave="onPanelLeave"
        >
        <div v-if="open && item.substitute" class="absent-panel">
            <div class="absent-panel__body mt-5 border-t border-border pt-5">
            <p class="text-[14px] leading-5 text-muted">{{ text('BELVEB_ABSENT_WHO') }}</p>
            <div class="mt-4 flex items-start gap-4">
                <belveb-avatar class="shrink-0" :view="item.substitute.avatar || {}" :size="64"></belveb-avatar>
                <div class="min-w-0">
                    <p class="text-[16px] font-bold leading-6 text-foreground">
                        <a
                            v-if="item.substitute.url"
                            class="text-primary"
                            :href="item.substitute.url"
                            @click.stop
                        >{{ item.substitute.name }}</a>
                        <template v-else>{{ item.substitute.name }}</template>
                        <span v-if="item.acting" class="font-medium text-muted"> {{ text('BELVEB_ABSENT_ACTING') }}</span>
                    </p>
                    <p v-if="item.substitute.position" class="mt-1 text-[14px] leading-5 text-muted">{{ item.substitute.position }}</p>
                    <p v-if="item.substitute.department" class="mt-0.5 text-[14px] leading-5 text-heading">{{ item.substitute.department }}</p>
                </div>
            </div>
            <p v-if="item.scopeLabel" class="mt-4 text-[14px] leading-5 text-foreground">
                <span class="text-muted">{{ text('BELVEB_ABSENT_DUTIES') }}</span>
                {{ ' ' }}{{ item.scopeLabel }}
            </p>
            <p v-if="item.orderLabel" class="mt-2 text-[14px] leading-5 text-foreground">
                <span class="text-muted">{{ text('BELVEB_ABSENT_ORDER') }}</span>
                {{ ' ' }}{{ item.orderLabel }}
            </p>
            </div>
        </div>
        </transition>
    </article>
</template>
