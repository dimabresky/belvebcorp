<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<article
    v-for="card in items"
    :key="card.id"
    class="awards-my-card"
    :class="'awards-card awards-card--' + card.code"
    data-awards-my-card
>
    <span class="awards-my-card__year">{{ card.year }}</span>
    <p class="awards-my-card__type">{{ card.type }}</p>
    <p v-if="card.badge" class="awards-my-card__badge">
        <img v-if="card.badgeIcon" :src="card.badgeIcon" width="18" height="18" alt="" aria-hidden="true">
        {{ card.badge }}
    </p>
    <p v-if="card.date" class="awards-my-card__date">{{ text('BELVEB_AWARDS_MY_DATE') }}: {{ card.date }}</p>
    <p v-if="card.reason" class="awards-my-card__reason" style="white-space: pre-line">{{ card.reason }}</p>
    <button
        v-if="card.hasScan"
        type="button"
        class="btn btn-primary-sm mt-4"
        :disabled="scanBusy === card.id"
        @click="downloadScan(card)"
    >
        <ui-loader v-if="scanBusy === card.id" class="awards-my-scan-loader"></ui-loader>
        <span v-else>{{ text('BELVEB_AWARDS_MY_SCAN') }}</span>
    </button>
    <p v-if="scanError === card.id" class="mt-2 text-[13px] text-danger" role="status">{{ text('BELVEB_AWARDS_SCAN_NOT_FOUND') }}</p>
</article>
