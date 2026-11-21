<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="vacancies-list">
    <div class="flex w-full flex-col">
        <div class="flex flex-col gap-5">
            <vacancies-card
                v-for="item in items"
                :key="item.id"
                :item="item"
                :open="openId === item.id"
                :user="user"
                :urls="urls"
                :busy="busy"
                :images="images"
                @toggle="$emit('toggle', item.id)"
                @apply="$emit('apply', item)"
            ></vacancies-card>
        </div>
        <ui-pager
            :page="page"
            :pages="pages"
            :labels="pagerLabels"
            @change="$emit('page', $event)"
        ></ui-pager>
    </div>
</template>
