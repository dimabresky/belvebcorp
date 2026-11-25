<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<article
    v-for="card in items"
    :key="card.id"
    class="awards-card"
    :class="'awards-card--' + card.code"
    :style="card.cardBg ? { '--awards-card-bg': 'url(' + card.cardBg + ')' } : null"
    :aria-labelledby="'awards-card-' + card.id"
    data-awards-card
    tabindex="-1"
>
    <div class="awards-card__hero">
        <span v-if="card.badge" class="awards-card__badge">
            <img v-if="card.badgeIcon" :src="card.badgeIcon" width="15" height="15" alt="" aria-hidden="true">
            <span class="awards-card__badge-text">{{ card.badge }}</span>
        </span>
    </div>
    <div class="awards-card__body">
        <belveb-avatar-frame :view="card.avatar || {}" :size="65"></belveb-avatar-frame>
        <div class="awards-card__meta">
            <p :id="'awards-card-' + card.id" class="awards-card__name">{{ card.name }}</p>
            <p v-if="card.position" class="awards-card__position">{{ card.position }}</p>
            <p v-if="card.department" class="awards-card__department">{{ card.department }}</p>
        </div>
    </div>
</article>
