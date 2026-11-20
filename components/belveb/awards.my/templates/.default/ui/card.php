<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$ribbon = $this->GetFolder() . '/images/year-ribbon.svg';
?>
<article
    v-for="card in items"
    :key="card.id"
    class="awards-my-card"
    :class="'awards-card awards-card--' + card.code"
    data-awards-my-card
>
    <span class="awards-my-card__ribbon">
        <img src="<?= htmlspecialcharsbx($ribbon) ?>" width="54.03" height="63.2812" alt="" aria-hidden="true">
        <span class="awards-my-card__year">{{ card.year }}</span>
    </span>
    <div class="awards-my-card__medal">
        <img v-if="card.badgeIcon" :src="card.badgeIcon" alt="">
    </div>
    <p class="awards-my-card__title">{{ card.badge || card.type }}</p>
</article>
