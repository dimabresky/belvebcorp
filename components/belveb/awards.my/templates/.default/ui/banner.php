<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$images = $this->GetFolder() . '/images/';
// Same file used to be the medal; browsers keep it for 30 days.
$cup = SITE_TEMPLATE_PATH . '/images/awards/banner-lk-cup.png?v=2';
$chevron = $images . 'icon-chevron.svg';
$arrow = $images . 'icon-arrow.svg';
?>
<div v-if="years.length" class="awards-my-head">
    <div class="awards-my-head__row">
        <h2 class="awards-my-head__title">{{ text('BELVEB_AWARDS_MY_TITLE') }}</h2>
        <div class="awards-my-head__tools">
            <div class="relative" v-if="years.length">
                <button
                    type="button"
                    class="awards-my-year"
                    :aria-label="text('BELVEB_AWARDS_MY_YEAR')"
                    :aria-expanded="yearOpen ? 'true' : 'false'"
                    @click="yearOpen = !yearOpen"
                >
                    {{ year }}
                    <img class="awards-my-year__chevron" src="<?= htmlspecialcharsbx($chevron) ?>" width="20" height="20" alt="" aria-hidden="true">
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
            <a :href="awardsUrl" class="awards-my-all">
                {{ text('BELVEB_AWARDS_MY_ALL') }}
                <img class="awards-my-all__arrow" src="<?= htmlspecialcharsbx($arrow) ?>" width="11.0355" height="11.0355" alt="" aria-hidden="true">
            </a>
        </div>
    </div>
    <div class="awards-my-banner">
        <div class="awards-my-banner__text">
            <p class="awards-my-banner__title">{{ text('BELVEB_AWARDS_MY_BANNER_TITLE') }}</p>
            <p class="awards-my-banner__lead"><span class="awards-my-banner__accent">{{ text('BELVEB_AWARDS_MY_BANNER_ACCENT') }}</span>{{ text('BELVEB_AWARDS_MY_BANNER_TEXT') }}</p>
        </div>
        <img class="awards-my-banner__cup" src="<?= htmlspecialcharsbx($cup) ?>" width="346" height="277" alt="" aria-hidden="true">
    </div>
</div>
