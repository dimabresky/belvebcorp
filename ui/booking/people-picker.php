<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="booking-people-picker">
<div class="absolute right-0 left-0 z-10 mt-1 rounded-[12px] border border-border bg-white shadow">
    <input ref="lookup" class="h-10 w-full border-b border-border px-3 text-[16px] text-foreground outline-none" type="text" :value="query" :placeholder="placeholder" @input="onQuery($event.target.value)">
    <ul class="max-h-48 overflow-auto py-1">
        <li v-for="person in found" :key="person.id">
            <button type="button" class="w-full px-3 py-1.5 text-left text-[16px] hover:bg-canvas" :class="picked(person.id) ? 'text-primary' : 'text-foreground'" @click="$emit('toggle', person)">{{ picked(person.id) ? '✓ ' : '' }}{{ person.name }}</button>
        </li>
        <li v-if="!loading && found.length === 0" class="px-3 py-2 text-[14px] text-muted">{{ empty }}</li>
    </ul>
</div>
</template>
<script>
// Employee search (debounced) shared by dialogs; emits toggle({id, name}) and close (click outside the parent block).
BX.Vue3.BitrixVue.mutableComponent('booking-people-picker', {
    props: {
        selected: {type: Array, default: function () { return []; }},
    },
    data: function () {
        return {query: '', found: [], loading: true, timer: 0};
    },
    computed: {
        placeholder: function () {
            return BX.message('BELVEB_BOOKING_PEOPLE_SEARCH');
        },
        empty: function () {
            return BX.message('BELVEB_BOOKING_PEOPLE_EMPTY');
        },
    },
    mounted: function () {
        var self = this;
        this.onOutside = function (event) {
            var scope = self.$el.parentElement;
            if (scope && !scope.contains(event.target)) {
                self.$emit('close');
            }
        };
        document.addEventListener('mousedown', this.onOutside);
        this.$refs.lookup.focus();
        this.load('');
    },
    beforeUnmount: function () {
        clearTimeout(this.timer);
        document.removeEventListener('mousedown', this.onOutside);
    },
    methods: {
        picked: function (id) {
            return this.selected.some(function (person) {
                return person.id === id;
            });
        },
        onQuery: function (value) {
            var self = this;
            this.query = value;
            clearTimeout(this.timer);
            this.timer = setTimeout(function () {
                self.load(value);
            }, 300);
        },
        load: function (query) {
            var self = this;
            this.loading = true;
            BX.Booking.action('people', {query: query}).then(function (response) {
                if (self.query === query) {
                    self.found = (response.data && response.data.people) || [];
                    self.loading = false;
                }
            }, function () {
                if (self.query === query) {
                    self.found = [];
                    self.loading = false;
                }
            });
        },
    },
    template: '#booking-people-picker',
});
</script>
