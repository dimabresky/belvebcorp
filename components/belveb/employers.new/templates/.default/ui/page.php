<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="new-employees-page">
    <div class="w-full min-w-0">
        <h2 class="text-[30px] font-bold text-foreground">{{ text('BELVEB_NEW_TITLE') }}</h2>
        <p class="mt-2 max-w-[520px] text-[15px] leading-5 text-muted">{{ text('BELVEB_NEW_SUBTITLE') }}</p>
        <div class="mt-6">
            <new-toolbar
                :period="filter.period"
                :department-id="filter.departmentId"
                :city="filter.city"
                :departments="departments"
                :cities="cities"
                :loading="catalogsLoading"
                :failed="catalogsFailed"
                @period="setPeriod"
                @department="setDepartment"
                @city="setCity"
                @retry="retry"
            ></new-toolbar>
        </div>
        <p class="mt-4 text-[15px] leading-5 text-muted">{{ text('BELVEB_NEW_HINT') }}</p>
        <div class="mt-4">
            <new-tabs :options="tabs" :model-value="filter.tab" @update:model-value="setTab"></new-tabs>
        </div>
        <h3 v-if="showHeading" class="mt-6 text-[20px] font-medium text-heading">{{ heading }}</h3>
        <div class="mt-4">
            <new-skeleton v-if="status === 'loading'"></new-skeleton>
            <new-states
                v-else-if="emptyKind"
                :kind="emptyKind"
                :images="images"
                @week="showWeek"
                @reset="resetFilters"
                @all="showAll"
                @retry="retry"
            ></new-states>
            <div v-else class="new-grid">
                <new-card
                    v-for="item in items"
                    :key="item.id + '-' + item.startDate"
                    :person="item"
                    :phone-icon="phoneIcon"
                    :mail-icon="mailIcon"
                    :office-icon="officeIcon"
                    :gift-icon="giftIcon"
                    @greet="openGreet"
                ></new-card>
            </div>
        </div>
        <p v-if="status === 'more-error'" class="mt-6 text-center text-[15px] text-muted">
            {{ text('BELVEB_NEW_MORE_ERROR') }}
            <button type="button" class="ml-2 text-primary" @click="retryMore">{{ text('BELVEB_NEW_RETRY') }}</button>
        </p>
        <div v-else-if="hasMore" class="mt-6 flex justify-center">
            <button
                type="button"
                class="btn btn-primary new-more inline-flex items-center gap-2"
                @click="more"
            >
                <span v-if="status === 'more'" class="new-spin" aria-hidden="true"></span>
                {{ text('BELVEB_NEW_MORE') }}
            </button>
        </div>
        <welcome-greet
            v-if="active"
            :person="active"
            @close="active = null"
            @done="onGreeted"
            @already="onAlready"
        ></welcome-greet>
    </div>
</template>
