<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="departments-people">
    <departments-states v-if="!people.length" status="employees" :images="images"></departments-states>
    <div v-else class="grid grid-cols-1 gap-4 xl:grid-cols-2">
        <div v-for="person in people" :key="person.id" class="cursor-pointer" @click="onOpen($event, person)">
            <belveb-person-card :person="person" :avatar-size="72">
                <template v-slot:contacts>
                    <p v-if="person.phone" class="flex items-center gap-2 text-[15px] leading-5 text-foreground">
                        <img :src="images + 'icon-phone.svg'" width="17" height="17" alt="">
                        <a :href="person.tel || undefined" :aria-label="text('BELVEB_DEPARTMENTS_PHONE')">{{ person.phone }}</a>
                    </p>
                    <p v-if="person.email" class="mt-1 flex items-start gap-2 text-[15px] leading-5 text-foreground">
                        <img class="mt-0.5 shrink-0" :src="images + 'icon-email.svg'" width="17" height="17" alt="">
                        <a class="min-w-0 [overflow-wrap:anywhere]" :href="person.mailto || undefined" :aria-label="text('BELVEB_DEPARTMENTS_EMAIL')">{{ person.email }}</a>
                    </p>
                </template>
            </belveb-person-card>
        </div>
    </div>
</template>
