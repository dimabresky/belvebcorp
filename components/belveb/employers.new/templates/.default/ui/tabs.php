<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="new-tabs">
    <div class="new-status" role="tablist" :aria-label="text('BELVEB_NEW_TABS')">
        <span class="new-status__thumb" aria-hidden="true"></span>
        <button
            v-for="(option, index) in options"
            :key="option.id"
            type="button"
            role="tab"
            class="new-status__tab"
            :aria-selected="option.id === modelValue ? 'true' : 'false'"
            @click="$emit('update:modelValue', option.id)"
            @keydown="onKey($event, index)"
        >{{ option.label }}<span class="new-status__count">&nbsp;({{ option.count }})</span></button>
    </div>
</template>
