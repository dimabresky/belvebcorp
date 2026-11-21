<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="vacancies-documents">
    <div class="rounded-[10px] border border-border px-[15px] py-[10px]">
        <p class="text-[18px] font-bold leading-5 text-heading">{{ text('BELVEB_VACANCIES_DOCS') }}</p>
        <ul class="mt-[10px] flex flex-col gap-2">
            <li v-for="(doc, index) in documents" :key="index" class="flex items-center justify-between gap-3">
                <span class="flex min-w-0 items-center gap-[25px]">
                    <span class="inline-flex size-[50px] shrink-0 items-center justify-center rounded-[10px] bg-[#e9ecff]">
                        <img :src="images + fileIcon(doc.ext)" width="40" height="45" alt="">
                    </span>
                    <span class="min-w-0">
                        <span class="block truncate text-[15px] font-medium leading-[17px] text-foreground">{{ doc.name }}</span>
                        <span class="mt-[3px] block text-[13px] leading-[15px] text-muted">{{ doc.sizeText }}</span>
                    </span>
                </span>
                <a
                    class="inline-flex size-[30px] shrink-0 items-center justify-center"
                    :href="doc.src"
                    :download="doc.name"
                    :aria-label="text('BELVEB_VACANCIES_DOCS_DOWNLOAD')"
                    target="_blank"
                    rel="noopener"
                >
                    <img :src="images + 'icon-download.svg'" width="30" height="30" alt="">
                </a>
            </li>
        </ul>
    </div>
</template>
