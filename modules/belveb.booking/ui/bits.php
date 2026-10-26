<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="belveb-booking-status-badge">
<span class="inline-flex items-center rounded-[15px] px-3 font-medium" :class="[tone, large ? 'min-h-[36px] py-1 text-[20pt] leading-[26pt]' : 'h-[28px] text-[13px] leading-[15px]']">{{ label }}</span>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('belveb-booking-status-badge', {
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
                completed: 'bg-canvas text-muted',
                cancelled: 'bg-[#fde8e8] text-[#e25b5b]',
                editing: 'bg-tint text-heading',
                rebook: 'bg-tint text-heading',
            };
            return tones[this.status] || 'bg-canvas text-foreground';
        },
    },
    template: '#belveb-booking-status-badge',
});
</script>
<template id="belveb-booking-amenity-tag">
<li class="inline-flex min-h-[40px] items-center gap-[10px] rounded-[15px] bg-tint px-[22px] text-[18pt] font-medium leading-[24pt] text-heading">
    <img :src="amenity.icon" :width="amenity.width" :height="amenity.height" alt="">
    <span>{{ amenity.name }}</span>
</li>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('belveb-booking-amenity-tag', {
    props: {
        amenity: {type: Object, required: true},
    },
    template: '#belveb-booking-amenity-tag',
});
</script>
<template id="belveb-booking-meta-item">
<span class="inline-flex items-center gap-[7px] font-medium text-heading" :class="large ? 'text-[20pt] leading-[26pt]' : 'text-[15px] leading-[15px]'">
    <img :src="icon" :width="width" :height="height" alt="">
    {{ text }}
</span>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('belveb-booking-meta-item', {
    props: {
        icon: {type: String, required: true},
        text: {type: String, required: true},
        width: {type: String, default: '20'},
        height: {type: String, default: '20'},
        large: {type: Boolean, default: false},
    },
    template: '#belveb-booking-meta-item',
});
</script>
<template id="belveb-booking-tabs">
<div class="inline-flex items-end gap-[46px] border-b border-border" role="tablist">
    <a
        class="-mb-px min-w-[302px] border-b-[3px] pb-0 text-center text-[30px] font-bold leading-[43px]"
        :class="page === 'rooms' ? 'border-primary text-foreground' : 'border-transparent pb-[3px] text-muted'"
        :href="urls.rooms"
        role="tab"
        :aria-selected="page === 'rooms' ? 'true' : 'false'"
    ><?= GetMessage('BELVEB_BOOKING_TAB_ROOMS') ?></a>
    <a
        class="text-[30px] font-bold leading-[43px]"
        :class="page === 'my' ? '-mb-px border-b-[3px] border-primary text-foreground' : 'pb-[3px] text-muted'"
        :href="urls.my"
        role="tab"
        :aria-selected="page === 'my' ? 'true' : 'false'"
    ><?= GetMessage('BELVEB_BOOKING_TAB_MINE') ?></a>
</div>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('belveb-booking-tabs', {
    props: {
        page: {type: String, required: true},
        urls: {type: Object, required: true},
    },
    template: '#belveb-booking-tabs',
});
</script>
<template id="belveb-booking-info-banner">
<p class="rounded-[15px] bg-tint px-4 py-3 text-[15px] font-medium leading-[22px] text-heading">{{ text }}</p>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('belveb-booking-info-banner', {
    props: {
        text: {type: String, required: true},
    },
    template: '#belveb-booking-info-banner',
});
</script>
<template id="belveb-booking-pagination">
<nav class="mt-6 flex items-center justify-center gap-4" aria-label="<?= GetMessage('BELVEB_BOOKING_PAGES') ?>">
    <button type="button" class="text-[15px] text-muted disabled:opacity-40" :disabled="page <= 1" @click="$emit('change', page - 1)">‹</button>
    <button
        v-for="item in items"
        :key="item"
        type="button"
        class="text-[15px]"
        :class="item === page ? 'font-bold text-primary' : 'text-muted'"
        @click="$emit('change', item)"
    >{{ item }}</button>
    <button type="button" class="text-[15px] text-muted disabled:opacity-40" :disabled="page >= pages" @click="$emit('change', page + 1)">›</button>
</nav>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('belveb-booking-pagination', {
    props: {
        page: {type: Number, required: true},
        pages: {type: Number, required: true},
    },
    computed: {
        items: function () {
            var rows = [];
            var number;
            for (number = 1; number <= this.pages; number++) {
                rows.push(number);
            }
            return rows;
        },
    },
    template: '#belveb-booking-pagination',
});
</script>
