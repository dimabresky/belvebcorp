<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<div class="mt-4 flex h-[18px] items-center gap-3 text-[13px] leading-[15px] text-heading">
    <template v-if="selectedCount > 0">
        <span>{{ selectedText }}</span>
        <button type="button" class="text-primary" @click="clearSelection">{{ text('BELVEB_MEDIA_ALBUM_CLEAR') }}</button>
    </template>
</div>
<ui-photoswipe :group-key="page" :options="pswpOptions" @register="onRegister">
    <div class="mt-2 grid grid-cols-5 gap-[9px]" role="list" :aria-label="text('BELVEB_MEDIA_ALBUM_GRID_LABEL')">
        <div v-for="(photo, index) in photos" :key="photo.id" class="relative aspect-square overflow-hidden rounded-[5px] bg-gray-100" role="listitem">
            <a
                class="block size-full"
                :href="photo.large.src"
                :data-pswp-width="photo.large.width > 0 ? photo.large.width : null"
                :data-pswp-height="photo.large.height > 0 ? photo.large.height : null"
                :data-photo-id="photo.id"
                :aria-label="photo.title"
            >
                <img v-if="photo.preview" class="size-full object-cover" :src="photo.preview" width="480" height="480" loading="lazy" :alt="photo.title">
            </a>
            <label class="absolute bottom-0 left-0 flex size-8 cursor-pointer items-center justify-center" @click.stop>
                <input
                    type="checkbox"
                    class="belveb-photo-check size-5 cursor-pointer appearance-none rounded-[5px] border-2 border-surface bg-black/20 checked:border-primary checked:bg-primary"
                    :checked="selected.has(photo.id)"
                    :aria-label="text('BELVEB_MEDIA_ALBUM_SELECT_PHOTO').replace('#N#', String(photoNumber(index)))"
                    @click.stop="toggle(photo, index, $event)"
                >
            </label>
        </div>
    </div>
</ui-photoswipe>
