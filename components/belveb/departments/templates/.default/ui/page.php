<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<template id="departments-page">
    <div class="w-full min-w-0">
        <departments-states
            v-if="status === 'error' && !item"
            status="error"
            :busy="busy"
            :images="images"
            @retry="retry"
        ></departments-states>
        <template v-else-if="view === 'landing'">
            <departments-search
                :value="qInput"
                :images="images"
                @input="onSearch"
                @reset="resetLanding"
            ></departments-search>
            <ui-choice-chips
                class="mt-5"
                :options="chips"
                :model-value="group"
                tone="solid"
                :label="text('BELVEB_DEPARTMENTS_CHIPS_LABEL')"
                @pick="onChip"
            ></ui-choice-chips>
            <departments-states
                v-if="status === 'empty'"
                class="mt-6"
                status="empty"
                :busy="busy"
                :images="images"
                @reset="resetLanding"
            ></departments-states>
            <departments-landing v-else class="mt-8" :groups="groups" @open="openCard"></departments-landing>
        </template>
        <div v-else class="flex items-start gap-6">
            <departments-tree
                class="w-[300px] shrink-0"
                :groups="visibleTree"
                :current-id="item ? item.id : 0"
                :query="treeQuery"
                :images="images"
                @search="treeQuery = $event"
                @open="openTree"
            ></departments-tree>
            <div class="min-w-0 flex-1">
                <div v-if="busy && !item" class="h-[180px] rounded-[16px] bg-surface departments-skel" aria-hidden="true"></div>
                <departments-states
                    v-else-if="!item || status === 'missing'"
                    status="missing"
                    :busy="busy"
                    :images="images"
                    @retry="retry"
                ></departments-states>
                <template v-else>
                    <h2 class="text-[32px] font-bold leading-[38px] text-foreground">{{ item.name }}</h2>
                    <departments-tabs
                        :tab="tab"
                        :info-href="tabHref('info')"
                        :employees-href="tabHref('employees')"
                        :documents-href="tabHref('documents')"
                        @select="onTab"
                    ></departments-tabs>
                    <div class="mt-6" :aria-busy="busy ? 'true' : 'false'">
                        <div v-if="tab === 'info'">
                            <div v-if="item.heads && item.heads.length" class="grid grid-cols-1 gap-4 xl:grid-cols-2">
                                <departments-head v-for="person in item.heads" :key="person.id" :person="person" :images="images"></departments-head>
                            </div>
                            <div v-if="item.descriptionHtml" :class="item.heads && item.heads.length ? 'mt-8' : ''">
                                <h3 class="text-[20px] font-bold leading-6 text-heading">{{ text('BELVEB_DEPARTMENTS_ABOUT') }}</h3>
                                <div class="departments-html mt-3 text-[16px] leading-6 text-foreground" v-html="item.descriptionHtml"></div>
                            </div>
                            <p v-if="item.location" class="mt-4 text-[16px] leading-6 text-foreground">{{ item.location }}</p>
                            <departments-states
                                v-if="!(item.heads && item.heads.length) && !item.descriptionHtml && !item.location"
                                status="info"
                                :images="images"
                            ></departments-states>
                        </div>
                        <departments-people
                            v-else-if="tab === 'employees'"
                            :people="employees"
                            :images="images"
                            @open="openPerson"
                        ></departments-people>
                        <departments-documents
                            v-else
                            :documents="visibleDocs"
                            :query="docQuery"
                            :images="images"
                            :star="star"
                            :empty="documents.length === 0"
                            :download-url="downloadUrl"
                            :element-id="item.id"
                            @search="docQuery = $event"
                            @clear="docQuery = ''"
                            @favorite="onFavorite"
                            @download="onDownload"
                        ></departments-documents>
                    </div>
                </template>
            </div>
        </div>
    </div>
</template>
