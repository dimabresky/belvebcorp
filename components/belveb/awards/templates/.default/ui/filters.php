<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<div v-if="years.length || departments.length" class="awards-filters mt-8 flex flex-wrap items-center gap-4">
    <ui-period-pills
        v-if="years.length"
        :options="yearOptions"
        :model-value="String(year)"
        :label="text('BELVEB_AWARDS_YEAR')"
        @update:model-value="setYear"
    ></ui-period-pills>
    <div v-if="departments.length" ref="dept" class="relative min-w-[280px] max-w-[420px] flex-1">
        <button
            type="button"
            class="awards-dept flex h-[55px] w-full items-center justify-between gap-3 rounded-[15px] border border-border bg-surface px-4 text-left text-[15px] text-foreground"
            :aria-expanded="deptOpen ? 'true' : 'false'"
            :aria-label="text('BELVEB_AWARDS_DEPARTMENTS')"
            @click="toggleDept"
        >
            <span class="min-w-0 truncate">{{ department || text('BELVEB_AWARDS_DEPARTMENTS') }}</span>
            <span class="awards-chevron shrink-0" :class="deptOpen ? 'awards-chevron-up' : ''" aria-hidden="true"></span>
        </button>
        <div v-if="deptOpen" class="awards-menu" role="listbox">
            <div class="border-b border-border p-3">
                <input
                    ref="deptSearch"
                    type="search"
                    class="h-10 w-full rounded-[10px] border border-border bg-surface px-3 text-[15px] text-foreground outline-none"
                    :placeholder="text('BELVEB_AWARDS_SEARCH')"
                    :value="deptQuery"
                    maxlength="100"
                    @input="deptQuery = $event.target.value"
                >
            </div>
            <button
                type="button"
                role="option"
                class="awards-dept-option block w-full px-4 py-3 text-left text-[15px]"
                :class="department === '' ? 'is-current' : ''"
                :aria-selected="department === '' ? 'true' : 'false'"
                @click="setDepartment('')"
            >{{ text('BELVEB_AWARDS_DEPARTMENTS') }}</button>
            <p v-if="deptQuery.trim() && filteredDepartments.length === 0" class="px-4 py-6 text-center text-[15px] text-muted">{{ text('BELVEB_AWARDS_NOT_FOUND') }}</p>
            <button
                v-for="name in filteredDepartments"
                :key="name"
                type="button"
                role="option"
                class="awards-dept-option block w-full px-4 py-3 text-left text-[15px]"
                :class="name === department ? 'is-current' : ''"
                :aria-selected="name === department ? 'true' : 'false'"
                @click="setDepartment(name)"
            >{{ name }}</button>
        </div>
    </div>
</div>
