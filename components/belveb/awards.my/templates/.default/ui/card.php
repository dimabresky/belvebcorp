<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$more = $this->GetFolder() . '/images/icon-more.svg';
?>
<article
    v-for="card in items"
    :key="card.id"
    class="awards-my-card"
    :class="'awards-card awards-card--' + card.code"
    data-awards-my-card
>
    <span class="awards-my-card__bar" aria-hidden="true"></span>
    <span v-if="card.type" class="awards-my-card__chip">{{ card.type }}</span>
    <p class="awards-my-card__title">{{ card.badge || card.type }}</p>
    <p v-if="card.date" class="awards-my-card__date">{{ card.date }}</p>
    <a class="awards-my-card__more" :href="awardsUrl">
        {{ text('BELVEB_AWARDS_MY_MORE') }}
        <img src="<?= htmlspecialcharsbx($more) ?>" width="16" height="16" alt="" aria-hidden="true">
    </a>
    <p v-if="card.year" class="awards-my-card__year" aria-hidden="true">{{ card.year }}</p>
</article>
