<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$cup = SITE_TEMPLATE_PATH . '/images/awards/banner-lk-cup.png';
?>
<div v-if="years.length" class="awards-my-head">
    <div class="flex items-center justify-between gap-4">
        <h2 class="text-[30px] font-bold text-foreground">{{ text('BELVEB_AWARDS_MY_TITLE') }}</h2>
        <div class="flex items-center gap-4">
            <div class="relative" v-if="years.length">
                <button
                    type="button"
                    class="awards-my-year"
                    :aria-label="text('BELVEB_AWARDS_MY_YEAR')"
                    :aria-expanded="yearOpen ? 'true' : 'false'"
                    @click="yearOpen = !yearOpen"
                >
                    {{ year }}
                    <span class="awards-my-year__chevron" aria-hidden="true"></span>
                </button>
                <ul v-if="yearOpen" class="awards-my-year__list" role="listbox">
                    <li v-for="y in years" :key="y">
                        <a
                            :href="yearUrl(y)"
                            class="awards-my-year__option"
                            :class="{'is-active': y === year}"
                            @click="onYearClick($event, y)"
                        >{{ y }}</a>
                    </li>
                </ul>
            </div>
            <a :href="awardsUrl" class="text-button-empty text-primary">{{ text('BELVEB_AWARDS_MY_ALL') }} →</a>
        </div>
    </div>
    <div class="awards-my-banner mt-4">
        <div class="awards-my-banner__text">
            <p class="awards-my-banner__title">{{ text('BELVEB_AWARDS_MY_BANNER_TITLE') }}</p>
            <p class="awards-my-banner__lead">{{ text('BELVEB_AWARDS_MY_BANNER_TEXT') }}</p>
        </div>
        <img class="awards-my-banner__cup" src="<?= htmlspecialcharsbx($cup) ?>" alt="" aria-hidden="true">
    </div>
</div>
