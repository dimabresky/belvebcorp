<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="booking-status-badge">
<span class="inline-flex items-center gap-1.5 rounded-[15px] font-medium" :class="[tone, large ? 'h-[35px] min-w-[145px] justify-center whitespace-nowrap px-[22px] text-[20px] leading-[22px]' : 'h-[28px] px-3 text-[13px] leading-[15px]']">
    <svg v-if="status === 'rebook'" class="shrink-0" width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true">
        <path d="M17 2l4 4-4 4M3 11V9a3 3 0 0 1 3-3h15M7 22l-4-4 4-4M21 13v2a3 3 0 0 1-3 3H3" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
    </svg>
    {{ label }}
</span>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('booking-status-badge', {
    props: {
        status: {type: String, required: true},
        large: {type: Boolean, default: false},
    },
    computed: {
        label: function () {
            var labels = {
                booked: BX.message('BELVEB_BOOKING_STATUS_BOOKED'),
                available: BX.message('BELVEB_BOOKING_STATUS_AVAILABLE'),
                busy: BX.message('BELVEB_BOOKING_STATUS_BUSY'),
                unavailable: BX.message('BELVEB_BOOKING_STATUS_UNAVAILABLE'),
                completed: BX.message('BELVEB_BOOKING_STATUS_COMPLETED'),
                cancelled: BX.message('BELVEB_BOOKING_STATUS_CANCELLED'),
                editing: BX.message('BELVEB_BOOKING_EDIT_TITLE'),
                rebook: BX.message('BELVEB_BOOKING_REBOOK_TITLE'),
            };
            return labels[this.status] || this.status;
        },
        tone: function () {
            var tones = {
                booked: 'bg-primary text-white',
                available: 'bg-success text-white',
                busy: 'bg-[#e25b5b] text-white',
                unavailable: 'bg-[#c3c2d3] text-white',
                completed: 'bg-[#c3c2d3] text-white',
                cancelled: 'bg-[#f9b8bf] text-foreground',
                editing: 'bg-tint text-heading',
                rebook: 'bg-tint text-primary',
            };
            return tones[this.status] || 'bg-canvas text-foreground';
        },
    },
    template: '#booking-status-badge',
});
</script>
<template id="booking-amenity-tag">
<li class="inline-flex h-[35px] items-center gap-[10px] rounded-[15px] bg-tint px-[22px] text-[15px] font-medium leading-[22px] text-heading">
    <img class="h-5 w-5 shrink-0 object-contain" :src="amenity.icon" alt="">
    <span>{{ amenity.name }}</span>
</li>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('booking-amenity-tag', {
    props: {
        amenity: {type: Object, required: true},
    },
    template: '#booking-amenity-tag',
});
</script>
<template id="booking-meta-item">
<span class="inline-flex items-center gap-[7px] font-medium text-heading" :class="large ? 'text-[20px] leading-none' : 'text-[15px] leading-[15px]'">
    <img :src="icon" :width="width" :height="height" alt="">
    {{ text }}
</span>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('booking-meta-item', {
    props: {
        icon: {type: String, required: true},
        text: {type: String, required: true},
        width: {type: String, default: '20'},
        height: {type: String, default: '20'},
        large: {type: Boolean, default: false},
    },
    template: '#booking-meta-item',
});
</script>
<template id="booking-info-banner">
<div class="flex items-start gap-[10px] rounded-[15px] px-[14px] py-3 text-[15px] leading-[22px]" :class="tone === 'warn' ? 'border border-bk-warn-line bg-bk-warn-soft text-bk-warn-ink' : 'bg-bk-accent-soft text-bk-accent-ink'">
    <svg v-if="tone === 'warn'" class="mt-[2px] shrink-0" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 2.5 20h19L12 3z"></path><path d="M12 10v4M12 17.5v.01"></path></svg>
    <svg v-else class="mt-[2px] shrink-0" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 11v5M12 8v.01"></path></svg>
    <div>
        <p>{{ text }}</p>
        <p v-if="strong" class="mt-[2px] font-semibold">{{ strong }}</p>
    </div>
</div>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('booking-info-banner', {
    props: {
        text: {type: String, required: true},
        strong: {type: String, default: ''},
        tone: {type: String, default: 'info'}, // info | warn
    },
    template: '#booking-info-banner',
});
</script>
