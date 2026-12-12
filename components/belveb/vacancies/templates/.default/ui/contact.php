<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="vacancies-contact">
    <div class="flex flex-col gap-[10px]">
        <div class="rounded-[10px] bg-[#f3f5ff] px-[15px] pt-[18px] pb-[22px]">
            <p class="text-[18px] font-bold leading-7 text-heading">{{ text('BELVEB_VACANCIES_CONTACT') }}</p>
            <div class="mt-[11px] flex items-start gap-[25px]">
                <belveb-avatar class="shrink-0" :view="contact.avatar || {}" :size="85"></belveb-avatar>
                <div class="min-w-0">
                    <div class="flex flex-col gap-[5px]">
                        <p v-if="contact.name" class="text-[18px] font-bold leading-[22px] text-foreground">{{ contact.name }}</p>
                        <p v-if="contact.position" class="text-[13px] leading-[15px] text-muted">{{ contact.position }}</p>
                        <p v-if="contact.department" class="text-[13px] leading-[15px] text-heading">{{ contact.department }}</p>
                    </div>
                    <div class="mt-[15px] flex flex-col gap-[5px]">
                        <template v-if="contactPhones.length">
                            <p v-for="(phoneLine, phoneIndex) in contactPhones" :key="'vacancy-phone-' + phoneIndex" class="flex items-center gap-[5px] text-[15px] leading-5 text-foreground">
                                <img :src="images + 'icon-phone.svg'" width="17" height="17" alt="">
                                <a :href="phoneLine.href || undefined">{{ phoneLine.text }}</a>
                            </p>
                        </template>
                        <p v-if="contact.email" class="flex items-center gap-[5px] text-[15px] leading-5 text-foreground">
                            <img :src="images + 'icon-email.svg'" width="17" height="17" alt="">
                            <a :href="'mailto:' + contact.email">{{ contact.email }}</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
        <div class="rounded-[10px] bg-[#f3f5ff] pt-[14px] pr-[35px] pb-[23px] pl-5">
            <p class="text-[15px] font-bold leading-[18px] text-heading">{{ text('BELVEB_VACANCIES_CONTACT_HINT') }}</p>
            <p class="mt-[10px] text-[15px] leading-[17px] text-foreground">{{ text('BELVEB_VACANCIES_CONTACT_HINT_TEXT') }}</p>
        </div>
    </div>
</template>
