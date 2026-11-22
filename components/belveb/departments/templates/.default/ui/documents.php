<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="departments-documents">
    <div>
        <label class="relative block h-[44px] max-w-[430px]">
            <span class="sr-only">{{ text('BELVEB_DEPARTMENTS_DOCUMENTS_SEARCH_LABEL') }}</span>
            <input
                type="search"
                class="h-[44px] w-full rounded-[12px] border border-border bg-surface pr-10 pl-3 text-[14px] text-foreground outline-none placeholder:text-muted-soft [&::-webkit-search-cancel-button]:hidden"
                :value="query"
                :placeholder="text('BELVEB_DEPARTMENTS_DOCUMENTS_SEARCH')"
                maxlength="100"
                @input="$emit('search', $event.target.value)"
            >
            <img class="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2" :src="images + 'icon-search.svg'" width="16" height="16" alt="">
        </label>
        <departments-states
            v-if="!documents.length"
            class="mt-4"
            :status="empty ? 'documents' : 'docs-search'"
            :images="images"
            @reset="$emit('clear')"
        ></departments-states>
        <table v-else class="mt-4 w-full border-collapse text-left">
            <thead>
                <tr class="border-b border-muted-soft text-[13px] font-medium text-muted">
                    <th scope="col" class="px-2 py-3 font-medium">{{ text('BELVEB_DEPARTMENTS_DOCUMENTS_NAME') }}</th>
                    <th scope="col" class="w-[120px] px-2 py-3 font-medium">{{ text('BELVEB_DEPARTMENTS_DOCUMENTS_DATE') }}</th>
                    <th scope="col" class="w-[110px] px-2 py-3 font-medium">{{ text('BELVEB_DEPARTMENTS_DOCUMENTS_ACTIONS') }}</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="doc in documents" :key="doc.id" class="border-b border-tint">
                    <td class="px-2 py-3">
                        <span class="flex items-center gap-3">
                            <img :src="images + fileIcon(doc.ext)" width="32" height="36" alt="">
                            <span class="min-w-0">
                                <span class="block text-[15px] font-medium leading-5 text-foreground">{{ doc.name }}</span>
                                <span class="mt-0.5 block text-[13px] leading-4 text-muted">{{ doc.sizeText }}</span>
                            </span>
                        </span>
                    </td>
                    <td class="px-2 py-3 text-[15px] text-foreground">{{ doc.date }}</td>
                    <td class="px-2 py-3">
                        <span class="flex items-center gap-3">
                            <button
                                type="button"
                                class="inline-flex size-6 items-center justify-center"
                                :aria-pressed="doc.favorite ? 'true' : 'false'"
                                :aria-label="doc.favorite ? text('BELVEB_DEPARTMENTS_FAVORITE_ON') : text('BELVEB_DEPARTMENTS_FAVORITE')"
                                @click="$emit('favorite', doc)"
                            >
                                <img :src="star" width="20" height="20" alt="" :class="doc.favorite ? '' : 'opacity-40'">
                            </button>
                            <a
                                class="inline-flex size-6 items-center justify-center"
                                :href="href(doc)"
                                target="_blank"
                                rel="noopener"
                                :aria-label="text('BELVEB_DEPARTMENTS_DOWNLOAD') + ' ' + doc.name"
                                @click="$emit('download', $event)"
                            >
                                <img :src="images + 'icon-download.svg'" width="20" height="20" alt="">
                            </a>
                        </span>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
