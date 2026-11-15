<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="belveb-people-picker">
<div class="absolute right-0 left-0 z-10 mt-1 rounded-[12px] border border-bk-line bg-white p-[6px] shadow-[0_10px_30px_rgb(28_31_51/9%)]">
    <input ref="lookup" class="bk-ctl mb-1 h-10 w-full rounded-[8px] border border-bk-line px-3 text-[16px] text-bk-fg" type="text" :value="query" :placeholder="placeholder" @input="onQuery($event.target.value)">
    <ul class="grid max-h-48 gap-0.5 overflow-auto">
        <li v-for="person in found" :key="person.id">
            <button type="button" class="w-full cursor-pointer rounded-[8px] px-[10px] py-2 text-left text-[16px] hover:bg-bk-panel" :class="picked(person.id) ? 'text-bk-accent-ink' : 'text-bk-fg'" @click="$emit('toggle', person)">{{ picked(person.id) ? '✓ ' : '' }}{{ person.name }}</button>
        </li>
        <li v-if="!loading && found.length === 0" class="px-[10px] py-2 text-[14px] text-bk-muted">{{ empty }}</li>
    </ul>
</div>
</template>
<script>
// Search is a prop. multiple is false when the parent keeps one person and replaces them.
BX.Vue3.BitrixVue.mutableComponent('belveb-people-picker', {
    props: {
        selected: {type: Array, default: function () { return []; }},
        search: {type: Function, required: true},
        multiple: {type: Boolean, default: true},
        placeholder: {type: String, default: ''},
        empty: {type: String, default: ''},
    },
    data: function () {
        return {query: '', found: [], loading: true, timer: 0};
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
            if (typeof this.search !== 'function') {
                this.found = [];
                this.loading = false;
                return;
            }
            this.loading = true;
            Promise.resolve(this.search(query)).then(function (people) {
                if (self.query !== query) {
                    return;
                }
                self.found = Array.isArray(people) ? people : [];
                self.loading = false;
            }, function () {
                if (self.query !== query) {
                    return;
                }
                self.found = [];
                self.loading = false;
            });
        },
    },
    template: '#belveb-people-picker',
});
</script>
