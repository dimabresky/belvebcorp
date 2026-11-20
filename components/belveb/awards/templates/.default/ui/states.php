<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<div v-if="status === 'error'" class="awards-state" role="status">
    <img :src="icon('error')" width="85" height="85" alt="">
    <p class="awards-state__title">{{ text('BELVEB_AWARDS_LOAD_ERROR') }}</p>
    <p class="awards-state__text">{{ text('BELVEB_AWARDS_LOAD_ERROR_TEXT') }}</p>
    <button type="button" class="btn btn-primary-sm mt-6" :disabled="busy" @click="retry">
        {{ busy ? text('BELVEB_AWARDS_LOADING') : text('BELVEB_AWARDS_RETRY') }}
    </button>
</div>
<div v-else-if="status === 'noCategories'" class="awards-state" role="status">
    <img :src="icon('empty')" width="85" height="85" alt="">
    <p class="awards-state__title">{{ text('BELVEB_AWARDS_NO_CATEGORIES') }}</p>
</div>
<div v-else-if="status === 'empty'" class="awards-state" role="status">
    <img :src="icon('empty')" width="85" height="85" alt="">
    <p class="awards-state__title">{{ text('BELVEB_AWARDS_EMPTY_TAB') }}</p>
</div>
