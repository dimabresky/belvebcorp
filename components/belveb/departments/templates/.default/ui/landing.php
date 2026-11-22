<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="departments-landing">
    <div class="flex flex-col gap-8">
        <section v-for="group in groups" :key="group.code" :aria-labelledby="'departments-group-' + group.code">
            <h3 :id="'departments-group-' + group.code" class="text-[18px] font-bold uppercase tracking-[0.04em] text-heading">{{ group.title }} • {{ group.count }}</h3>
            <div class="mt-4 grid grid-cols-1 gap-4 xl:grid-cols-3">
                <a
                    v-for="card in group.cards"
                    :key="card.id"
                    :href="card.url"
                    class="flex min-h-[148px] flex-col rounded-[16px] border border-tint bg-surface p-5 text-left"
                    @click="onOpen($event, card.url)"
                >
                    <span class="text-[18px] font-bold leading-6 text-foreground">{{ card.name }}</span>
                    <span v-if="card.tag" class="mt-2 inline-flex w-fit rounded-full bg-tint px-2.5 py-0.5 text-[13px] text-heading">{{ card.tag }}</span>
                    <span class="mt-2 text-[15px] leading-5 text-muted">{{ card.headLine }}</span>
                    <span class="mt-auto pt-4 text-right text-[15px] text-heading">{{ card.employeeLabel }}</span>
                </a>
            </div>
        </section>
    </div>
</template>
