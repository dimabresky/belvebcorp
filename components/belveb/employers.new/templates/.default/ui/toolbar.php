<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="new-toolbar">
    <div class="flex flex-wrap items-center gap-4">
        <ui-period-pills
            :options="periods"
            :model-value="period"
            :label="text('BELVEB_NEW_PERIOD')"
            @update:model-value="$emit('period', $event)"
        ></ui-period-pills>
        <span class="h-8 w-px shrink-0 bg-border" aria-hidden="true"></span>
        <new-select
            class="min-w-0 flex-1"
            :label="text('BELVEB_NEW_DEPARTMENTS')"
            :value="departmentId"
            :empty-value="0"
            :options="departments"
            :searchable="true"
            :loading="loading"
            :failed="failed"
            :placeholder="text('BELVEB_NEW_SEARCH')"
            @pick="$emit('department', $event)"
            @retry="$emit('retry')"
        ></new-select>
        <new-select
            class="min-w-0 flex-1"
            :label="text('BELVEB_NEW_CITIES')"
            :value="city"
            :empty-value="''"
            :options="cityOptions"
            :loading="loading"
            :failed="failed"
            @pick="$emit('city', $event)"
            @retry="$emit('retry')"
        ></new-select>
    </div>
</template>
<template id="new-select">
    <div class="relative">
        <button
            type="button"
            class="flex h-[55px] w-full items-center justify-between gap-3 rounded-[15px] border border-border bg-surface px-4 text-left text-[15px] text-foreground"
            :aria-expanded="open ? 'true' : 'false'"
            @click="toggle"
        >
            <span class="min-w-0 truncate">{{ currentLabel }}</span>
            <span class="new-chevron shrink-0" :class="open ? 'new-chevron-up' : ''" aria-hidden="true"></span>
        </button>
        <div v-if="open" class="new-menu" role="listbox">
            <div v-if="searchable" class="border-b border-border p-3">
                <input
                    ref="search"
                    type="search"
                    class="h-10 w-full rounded-[10px] border border-border bg-surface px-3 text-[15px] text-foreground outline-none placeholder:text-muted-soft"
                    :placeholder="placeholder"
                    :value="query"
                    maxlength="100"
                    @input="query = $event.target.value"
                >
            </div>
            <div v-if="failed" class="px-4 py-6 text-center">
                <p class="text-[15px] text-muted">{{ text('BELVEB_NEW_DROPDOWN_ERROR') }}</p>
                <button type="button" class="btn btn-primary mt-4" @click="$emit('retry')">{{ text('BELVEB_NEW_RETRY') }}</button>
            </div>
            <div v-else-if="loading" class="flex flex-col gap-2 p-4" aria-hidden="true">
                <span class="new-skel h-4 w-4/5 rounded"></span>
                <span class="new-skel h-4 w-3/5 rounded"></span>
                <span class="new-skel h-4 w-2/3 rounded"></span>
            </div>
            <div v-else>
                <button
                    type="button"
                    role="option"
                    class="block w-full px-4 py-3 text-left text-[15px]"
                    :class="isAll ? 'bg-tint text-heading' : 'text-foreground'"
                    :aria-selected="isAll ? 'true' : 'false'"
                    @click="choose(emptyValue)"
                >{{ label }}</button>
                <p v-if="query.trim() && filtered.length === 0" class="px-4 py-6 text-center text-[15px] text-muted">{{ text('BELVEB_NEW_NOT_FOUND') }}</p>
                <button
                    v-for="option in filtered"
                    :key="option.id"
                    type="button"
                    role="option"
                    class="block w-full px-4 py-3 text-left text-[15px]"
                    :class="chosen(option) ? 'bg-tint text-heading' : 'text-foreground'"
                    :aria-selected="chosen(option) ? 'true' : 'false'"
                    @click="choose(option.id)"
                >{{ option.name }}</button>
            </div>
        </div>
    </div>
</template>
