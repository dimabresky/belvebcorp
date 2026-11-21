<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="belveb-birthday-home-card">
<article class="flex min-w-0 items-center gap-[21px]">
    <belveb-avatar-frame :view="person.avatar || {}" :size="85" kind="birthday"></belveb-avatar-frame>
    <div class="flex min-w-0 flex-col gap-5">
        <div class="flex flex-col gap-[5px]">
            <h3 class="employees-home-clamp text-[20px] font-medium leading-[23px] tracking-[-0.18px] text-heading" :title="person.name">{{ person.name }}</h3>
            <div v-if="person.department || person.position" class="flex flex-col gap-[10px]">
                <p v-if="person.department" class="employees-home-clamp text-[18px] leading-[18px] tracking-[-0.18px] text-muted-strong" :title="person.department">{{ person.department }}</p>
                <p v-if="person.position" class="employees-home-clamp text-[15px] leading-[15px] tracking-[-0.18px] text-heading" :title="person.position">{{ person.position }}</p>
            </div>
        </div>
        <div>
            <button v-if="mode === 'today' && person.state === 'open'" type="button" class="btn btn-primary-sm w-[105px] text-[15px]" :class="busy ? 'cursor-default bg-tint text-primary' : ''" :disabled="busy" :data-birthday-congratulate="person.id" @click="$emit('congratulate', person)">{{ text('BELVEB_EMPLOYEES_HOME_CONGRATULATE') }}</button>
            <span v-else-if="mode === 'today' && person.state === 'done'" data-birthday-done>
                <ui-status-chip kind="success" icon="party">{{ text('BELVEB_EMPLOYEES_HOME_DONE') }}</ui-status-chip>
            </span>
            <p v-else-if="mode === 'upcoming'" class="text-[15px] leading-[18px] text-muted">{{ person.dateLabel }}</p>
        </div>
    </div>
</article>
</template>
<script>
BX.Vue3.BitrixVue.mutableComponent('belveb-birthday-home-card', {
    props: {
        person: {type: Object, required: true},
        mode: {type: String, default: 'today'},
        busy: {type: Boolean, default: false},
    },
    emits: ['congratulate'],
    methods: {
        text: function (key) {
            return BX.message(key) || '';
        },
    },
    template: '#belveb-birthday-home-card',
});
</script>
