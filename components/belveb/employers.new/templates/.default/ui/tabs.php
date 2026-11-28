<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="new-tabs">
    <div class="inline-flex items-center rounded-full bg-border/60 p-1" role="tablist" :aria-label="text('BELVEB_NEW_TABS')">
        <button
            v-for="option in options"
            :key="option.id"
            type="button"
            role="tab"
            class="new-tab inline-flex h-8 items-center rounded-full px-4 text-[15px] font-medium"
            :class="option.id === modelValue ? 'bg-surface text-foreground' : 'text-muted'"
            :aria-selected="option.id === modelValue ? 'true' : 'false'"
            @click="$emit('update:modelValue', option.id)"
        >{{ option.label }} ({{ option.count }})</button>
    </div>
</template>
