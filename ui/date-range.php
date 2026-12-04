<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

if (defined('BELVEB_DATE_RANGE_UI')) {
    return;
}

define('BELVEB_DATE_RANGE_UI', true);

$iconCalendar = belvebTemplateImage('icon-calendar.svg');
?>
<template id="ui-date-range">
<div ref="box" class="ui-date-range relative" :class="variant === 'field' ? 'w-[340px]' : 'w-[240px]'">
    <div
        v-if="variant === 'field'"
        class="relative flex h-[45px] items-center rounded-md border px-3 pr-10"
        :class="error ? 'border-toast-error bg-surface' : 'border-border bg-surface'"
    >
        <span
            v-if="!from && !to"
            class="pointer-events-none absolute inset-y-0 left-3 right-10 flex items-center text-[18px] leading-5 tracking-[-0.144px] text-muted"
        >{{ labels.placeholder }}</span>
        <span class="flex min-w-0 flex-1 items-center justify-center gap-3" :class="from || to ? '' : 'opacity-0'">
            <input
                type="text"
                inputmode="numeric"
                maxlength="10"
                autocomplete="off"
                class="w-[6.6em] min-w-0 shrink-0 bg-transparent text-right text-[18px] leading-5 tracking-[-0.144px] text-heading outline-none"
                :aria-label="labels.from || labels.label"
            >
            <span class="shrink-0 text-[18px] leading-5 text-heading" aria-hidden="true">–</span>
            <input
                type="text"
                inputmode="numeric"
                maxlength="10"
                autocomplete="off"
                class="w-[6.6em] min-w-0 shrink-0 bg-transparent text-[18px] leading-5 tracking-[-0.144px] text-heading outline-none"
                :aria-label="labels.to || labels.label"
            >
        </span>
        <img class="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2" src="<?= $iconCalendar ?>" width="20" height="20" alt="">
    </div>
    <div
        v-else
        class="relative flex h-[52px] items-center rounded-[10px] border pr-3 pl-11"
        :class="error ? 'border-toast-error bg-surface' : (from ? 'border-primary bg-tint' : 'border-border bg-surface')"
    >
        <img class="pointer-events-none absolute top-1/2 left-4 -translate-y-1/2" src="<?= $iconCalendar ?>" width="20" height="20" alt="">
        <span class="flex min-w-0 flex-1 flex-col">
            <span class="text-[11px] leading-[13px] text-muted">{{ labels.label }}</span>
            <span class="ui-date-range__dates flex items-center gap-1">
                <input
                    type="text"
                    inputmode="numeric"
                    maxlength="10"
                    autocomplete="off"
                    class="w-[78px] bg-transparent text-[14px] leading-[17px] font-medium text-heading outline-none placeholder:font-normal placeholder:text-muted-soft"
                    :placeholder="labels.placeholder"
                    :aria-label="labels.from"
                >
                <span class="ui-date-range__sep text-[14px] leading-[17px] text-muted" aria-hidden="true">–</span>
                <input
                    type="text"
                    inputmode="numeric"
                    maxlength="10"
                    autocomplete="off"
                    class="w-[78px] bg-transparent text-[14px] leading-[17px] font-medium text-heading outline-none placeholder:font-normal placeholder:text-muted-soft"
                    :placeholder="labels.placeholder"
                    :aria-label="labels.to"
                >
            </span>
        </span>
    </div>
    <p v-if="error" class="mt-1 text-[14px] leading-[17px] text-toast-error">{{ labels.error }}</p>
</div>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('ui-date-range', {
    template: '#ui-date-range',
    props: {
        from: {type: String, default: ''},
        to: {type: String, default: ''},
        max: {type: String, default: ''},
        error: {type: Boolean, default: false},
        labels: {type: Object, default: function () { return {label: '', placeholder: '', from: '', to: '', error: ''}; }},
        variant: {type: String, default: 'split'},
    },
    emits: ['change', 'clear'],
    data: function () {
        return {
            silent: false,
        };
    },
    mounted: function () {
        var self = this;
        var options = {
            language: 'ru',
            format: 'dd.mm.yyyy',
            weekStart: 1,
            autohide: false,
            container: this.$refs.box,
        };
        if (this.max) {
            options.maxDate = this.toDisplay(this.max);
        }
        this.rangePicker = new DateRangePicker(this.$refs.box, options);
        // The end input only displays the date. Its own picker opens a second calendar.
        var startPicker = this.rangePicker.datepickers[0];
        this.rangePicker.datepickers[1].setOptions({showOnFocus: false, showOnClick: false});
        this.rangePicker.inputs[1].addEventListener('mousedown', function (event) {
            event.stopPropagation();
        });
        this.rangePicker.inputs[1].addEventListener('focus', function () {
            startPicker.show();
        });
        this.rangePicker.inputs.forEach(function (input) {
            input.addEventListener('changeDate', self.onDates);
        });
        this.set(this.from, this.to);
    },
    unmounted: function () {
        if (this.rangePicker) {
            this.rangePicker.destroy();
        }
    },
    methods: {
        toDisplay: function (iso) {
            return iso ? iso.slice(8, 10) + '.' + iso.slice(5, 7) + '.' + iso.slice(0, 4) : '';
        },
        set: function (from, to) {
            if (!this.rangePicker) {
                return;
            }
            this.silent = true;
            if (from) {
                this.rangePicker.setDates(this.toDisplay(from), this.toDisplay(to || from));
            } else {
                this.rangePicker.datepickers[0].setDate({clear: true});
            }
            this.silent = false;
        },
        onDates: function () {
            if (this.silent || !this.rangePicker) {
                return;
            }
            var dates = this.rangePicker.getDates('yyyy-mm-dd');
            var from = dates[0] || '';
            var to = dates[1] || '';
            if (!from !== !to) {
                return;
            }
            if (!from && !to) {
                if (this.from || this.to) {
                    this.$emit('clear');
                }

                return;
            }
            if (from === this.from && to === this.to) {
                return;
            }
            this.$emit('change', {from: from, to: to});
            if (from !== to) {
                this.rangePicker.datepickers.forEach(function (picker) {
                    picker.hide();
                });
            }
        },
    },
});
</script>
