<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

if (defined('BELVEB_PERSON_CARD_UI')) {
    return;
}

define('BELVEB_PERSON_CARD_UI', true);

include __DIR__ . '/../avatar-frame.php';
?>
<template id="belveb-person-card">
<article class="flex h-full flex-col rounded-[16px] border border-tint bg-surface p-5" :aria-labelledby="labelId">
    <div class="flex items-start justify-between gap-3">
        <belveb-avatar-frame :view="person.avatar || {}" :size="avatarSize" :kind="avatarKind"></belveb-avatar-frame>
        <slot name="meta"></slot>
    </div>
    <a v-if="person.profileUrl" :id="labelId" class="mt-4 block text-[17px] font-bold text-foreground underline-offset-2 hover:underline" :href="person.profileUrl">{{ person.name }}</a>
    <p v-else :id="labelId" class="mt-4 text-[17px] font-bold text-foreground">{{ person.name }}</p>
    <p v-if="person.position" class="mt-1 text-[13px] text-muted">{{ person.position }}</p>
    <p v-if="person.department" class="mt-1 text-[15px] text-heading">{{ person.department }}</p>
    <div v-if="$slots.contacts" class="mt-3 min-w-0">
        <slot name="contacts"></slot>
    </div>
    <div v-if="$slots.actions" class="mt-auto pt-4">
        <slot name="actions"></slot>
    </div>
</article>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('belveb-person-card', {
    props: {
        person: {type: Object, default: function () { return {}; }},
        avatarSize: {type: Number, default: 80},
        avatarKind: {type: String, default: ''},
    },
    computed: {
        labelId: function () {
            return 'person-card-' + (this.person.id || '0');
        },
    },
    template: '#belveb-person-card',
});
</script>
