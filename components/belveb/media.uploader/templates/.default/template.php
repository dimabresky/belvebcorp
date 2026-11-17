<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();

}

$config = [
    'elementId' => (int) $arResult['ELEMENT_ID'],
    'componentName' => (string) $arResult['COMPONENT'],
    'signedParameters' => (string) $arResult['SIGNED'],
    'limits' => $arResult['LIMITS'],
    'messages' => $arResult['MESSAGES'],
];
$json = json_encode($config, JSON_UNESCAPED_UNICODE);
?>
<div id="belveb-media-uploader" class="belveb-uploader" data-config="<?= htmlspecialcharsbx((string) $json) ?>"></div>
<template id="belveb-media-uploader-app">
    <div class="fixed inset-0 z-[1100] flex flex-col bg-white text-foreground" role="dialog" aria-modal="true" @keydown.esc.prevent="askClose">
        <div class="flex items-center justify-between gap-4 border-b border-border px-5 py-3">
            <div>
                <div class="text-lg font-medium">{{ messages.title }}<span v-if="album.name"> — {{ album.name }}</span></div>
                <div class="text-sm text-muted">{{ summary }}</div>
            </div>
            <button type="button" class="adm-btn" @click="askClose">{{ messages.close }}</button>
        </div>
        <div class="flex flex-wrap items-center gap-2 border-b border-border px-5 py-3">
            <button type="button" class="adm-btn" @click="pick('zip')" :disabled="uploading || processing">{{ messages.pickZip }}</button>
            <button type="button" class="adm-btn" @click="pick('files')" :disabled="uploading || processing">{{ messages.pickFiles }}</button>
            <button type="button" class="adm-btn" v-if="processing" @click="paused = true">{{ messages.pause }}</button>
            <button type="button" class="adm-btn" v-if="paused && job" @click="resume">{{ messages.resume }}</button>
            <button type="button" class="adm-btn" v-if="job && job.phase !== 'done'" @click="cancel">{{ messages.cancel }}</button>
            <span v-if="progressText" class="text-sm">{{ progressText }}</span>
            <button type="button" class="adm-btn" v-if="report.length" @click="showReport = true">{{ messages.skipped.replace('#COUNT#', report.length) }}</button>
            <button type="button" class="adm-btn" @click="removeAll">{{ messages.deleteAll }}</button>
            <button type="button" class="adm-btn" @click="sortBy('name')">{{ messages.sortName }}</button>
            <button type="button" class="adm-btn" @click="sortBy('created')">{{ messages.sortCreated }}</button>
        </div>
        <div v-if="selected.length" class="flex flex-wrap items-center gap-2 border-b border-border px-5 py-3">
            <button type="button" class="adm-btn" @click="selectLoaded">{{ messages.selectAll }}</button>
            <button type="button" class="adm-btn" @click="selected = []">{{ messages.clearSelection }}</button>
            <button type="button" class="adm-btn" @click="removeSelected">{{ messages.deleteSelected.replace('#COUNT#', selected.length) }}</button>
            <button type="button" class="adm-btn" @click="openTemplate(false)">{{ messages.templateAction }}</button>
            <button type="button" class="adm-btn" @click="retrySelected">{{ messages.retrySelected }}</button>
        </div>
        <div
            class="mx-5 mt-4 rounded border border-dashed border-border px-4 py-8 text-center text-muted"
            @dragover.prevent
            @drop.prevent="onDrop"
        >{{ messages.drop }}</div>
        <input ref="zip" type="file" accept=".zip,application/zip" class="hidden" @change="onPick('zip', $event)">
        <input ref="files" type="file" multiple class="hidden" @change="onPick('files', $event)">
        <div class="grid flex-1 grid-cols-[repeat(auto-fill,minmax(160px,1fr))] gap-3 overflow-auto p-5" ref="grid">
            <div v-for="(item, index) in items" :key="item.id" :data-id="item.id" class="tile relative overflow-hidden rounded border border-border" :class="item.status === 'error' ? 'border-red-500' : ''">
                <label class="absolute left-2 top-2 z-10 bg-white">
                    <input type="checkbox" :checked="selected.indexOf(item.id) >= 0" @click="toggle(item, index, $event)">
                </label>
                <img v-if="item.preview" :src="item.preview" :alt="item.title" loading="lazy" class="h-40 w-full object-cover">
                <input class="w-full border-0 px-2 py-1 text-sm" :value="item.title" @blur="saveTitle(item, $event)" @keydown.enter.prevent="saveTitle(item, $event)" @keydown.esc="revertTitle(item, $event)">
                <div class="flex items-center justify-between px-2 pb-2">
                    <button type="button" class="adm-btn" @click="removeOne(item)">×</button>
                    <button type="button" class="adm-btn" @click="item.menu = !item.menu">…</button>
                </div>
                <div v-if="item.menu" class="absolute inset-x-0 bottom-0 z-10 border border-border bg-white text-sm">
                    <button type="button" class="block w-full px-2 py-1 text-left" @click="movePlace(item, 'start')">{{ messages.moveStart }}</button>
                    <button type="button" class="block w-full px-2 py-1 text-left" @click="movePlace(item, 'end')">{{ messages.moveEnd }}</button>
                    <button type="button" class="block w-full px-2 py-1 text-left" @click="moveToPosition(item)">{{ messages.movePosition }}</button>
                </div>
                <div v-if="item.status === 'error'" class="px-2 pb-2 text-xs text-red-600">
                    {{ item.error }}
                    <button type="button" class="adm-btn" @click="retryOne(item)">{{ messages.retry }}</button>
                </div>
            </div>
            <div ref="sentinel" data-sentinel="1" class="h-8"></div>
        </div>
        <div v-if="showReport" class="absolute inset-0 z-10 flex items-center justify-center bg-black/40" @click.self="showReport = false">
            <div class="max-h-[80%] w-[640px] overflow-auto rounded bg-white p-4">
                <div class="mb-3 font-medium">{{ messages.report }}</div>
                <table class="w-full text-sm">
                    <tr v-for="(row, index) in report" :key="index">
                        <td class="py-1 pr-3">{{ row.name }}</td>
                        <td class="py-1 text-muted">{{ skipText(row.reason) }}</td>
                    </tr>
                </table>
                <button type="button" class="adm-btn mt-3" @click="copyReport">{{ messages.copy }}</button>
            </div>
        </div>
        <div v-if="templateOpen" class="absolute inset-0 z-10 flex items-center justify-center bg-black/40" @click.self="templateOpen = false">
            <div class="w-[640px] rounded bg-white p-4">
                <div class="mb-3 font-medium">{{ messages.templateAction }}</div>
                <label class="mb-2 block text-sm">{{ messages.templateTitle }}
                    <input class="w-full border border-border px-2 py-1" v-model="templateText">
                </label>
                <label class="mb-2 block text-sm">{{ messages.templateStart }}
                    <input class="w-full border border-border px-2 py-1" type="number" v-model.number="templateStart">
                </label>
                <div class="mb-3 text-sm text-muted">
                    <div v-for="(name, index) in templatePreview" :key="index">{{ name }}</div>
                </div>
                <button type="button" class="adm-btn" @click="applyTemplate(false)">{{ messages.templateSelected }}</button>
                <button type="button" class="adm-btn" @click="applyTemplate(true)">{{ messages.templateAll }}</button>
            </div>
        </div>
    </div>
</template>
