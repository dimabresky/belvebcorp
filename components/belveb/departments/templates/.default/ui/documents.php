<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="departments-documents">
    <div>
        <label v-if="!empty" class="departments-doc-search block">
            <span class="sr-only">{{ text('BELVEB_DEPARTMENTS_DOCUMENTS_SEARCH_LABEL') }}</span>
            <input
                type="search"
                class="departments-doc-input outline-none [&::-webkit-search-cancel-button]:hidden"
                :value="query"
                :placeholder="text('BELVEB_DEPARTMENTS_DOCUMENTS_SEARCH')"
                maxlength="100"
                @input="$emit('search', $event.target.value)"
            >
        </label>
        <departments-states
            v-if="!documents.length"
            :class="empty ? '' : 'mt-5'"
            :status="empty ? 'documents' : 'docs-search'"
            :images="images"
            @reset="$emit('clear')"
        ></departments-states>
        <table v-else class="departments-docs">
            <thead>
                <tr>
                    <th scope="col">{{ text('BELVEB_DEPARTMENTS_DOCUMENTS_NAME') }}</th>
                    <th scope="col" class="center">{{ text('BELVEB_DEPARTMENTS_DOCUMENTS_DATE') }}</th>
                    <th scope="col" class="center">{{ text('BELVEB_DEPARTMENTS_DOCUMENTS_ACTIONS') }}</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="doc in documents" :key="doc.id">
                    <td>
                        <span class="flex items-center gap-4">
                            <span class="departments-doc-badge" :class="'is-' + badge(doc.ext).kind">{{ badge(doc.ext).label }}</span>
                            <span class="min-w-0">
                                <span class="departments-doc-name block">{{ doc.name }}</span>
                                <span class="departments-doc-size block">{{ doc.sizeText }}</span>
                            </span>
                        </span>
                    </td>
                    <td class="center departments-doc-date">{{ doc.date }}</td>
                    <td class="center">
                        <span class="inline-flex items-center gap-2">
                            <button
                                type="button"
                                class="inline-flex size-6 items-center justify-center"
                                :aria-pressed="doc.favorite ? 'true' : 'false'"
                                :aria-label="doc.favorite ? text('BELVEB_DEPARTMENTS_FAVORITE_ON') : text('BELVEB_DEPARTMENTS_FAVORITE')"
                                @click="$emit('favorite', doc)"
                            >
                                <img :src="doc.favorite ? star : starOff" width="18" height="18" alt="">
                            </button>
                            <a
                                class="inline-flex size-6 items-center justify-center"
                                :href="href(doc)"
                                target="_blank"
                                rel="noopener"
                                :aria-label="text('BELVEB_DEPARTMENTS_DOWNLOAD') + ' ' + doc.name"
                            >
                                <img :src="images + 'icon-download.svg'" width="18" height="18" alt="">
                            </a>
                        </span>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
