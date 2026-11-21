<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="vacancies-contact">
    <div class="flex flex-col gap-3">
        <div class="rounded-[10px] bg-[#f3f5ff] px-[15px] py-[18px]">
            <p class="text-[14px] font-medium text-foreground">{{ text('BELVEB_VACANCIES_CONTACT') }}</p>
            <div class="mt-2 flex items-start gap-[25px]">
                <belveb-avatar class="shrink-0" :view="contact.avatar || {}" :size="85"></belveb-avatar>
                <div class="min-w-0">
                    <p v-if="contact.name" class="text-[18px] font-bold leading-[22px] text-foreground">{{ contact.name }}</p>
                    <p v-if="contact.position" class="mt-[5px] text-[13px] leading-[15px] text-muted">{{ contact.position }}</p>
                    <p v-if="contact.department" class="text-[13px] leading-[15px] text-primary">{{ contact.department }}</p>
                    <p v-if="contact.phone" class="mt-2 flex items-center gap-2 text-[14px] text-primary">
                        <img :src="images + 'icon-phone.svg'" width="16" height="16" alt="">
                        <a :href="telHref">{{ contact.phone }}</a>
                    </p>
                    <p v-if="contact.email" class="mt-1 flex items-center gap-2 text-[14px] text-primary">
                        <img :src="images + 'icon-email.svg'" width="16" height="16" alt="">
                        <a :href="'mailto:' + contact.email">{{ contact.email }}</a>
                    </p>
                </div>
            </div>
        </div>
        <div class="rounded-[10px] bg-[#f3f5ff] px-5 py-3.5">
            <p class="text-[14px] font-bold text-foreground">{{ text('BELVEB_VACANCIES_CONTACT_HINT') }}</p>
            <p class="mt-1 text-[13px] leading-4 text-muted">{{ text('BELVEB_VACANCIES_CONTACT_HINT_TEXT') }}</p>
        </div>
    </div>
</template>
