<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="vacancies-documents">
    <div class="rounded-[10px] border border-border px-[15px] py-2.5">
        <p class="text-[15px] font-medium text-foreground">{{ text('BELVEB_VACANCIES_DOCS') }}</p>
        <ul class="mt-2 flex flex-col gap-2">
            <li v-for="(doc, index) in documents" :key="index" class="flex items-center gap-3">
                <span class="inline-flex size-[50px] items-center justify-center rounded-[10px] bg-[#e9ecff]">
                    <img :src="images + 'icon-file.svg'" width="20" height="20" alt="">
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-[14px] text-foreground">{{ doc.name }}</span>
                    <span class="text-[13px] text-muted">{{ doc.sizeText }} · {{ doc.ext }}</span>
                </span>
                <a
                    class="inline-flex size-8 items-center justify-center"
                    :href="doc.src"
                    :download="doc.name"
                    :aria-label="text('BELVEB_VACANCIES_DOCS_DOWNLOAD')"
                    target="_blank"
                    rel="noopener"
                >
                    <img :src="images + 'icon-download.svg'" width="16" height="16" alt="">
                </a>
            </li>
        </ul>
    </div>
</template>
