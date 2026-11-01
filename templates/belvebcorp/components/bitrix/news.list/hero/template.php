<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$slides = [];
foreach (is_array($arResult['ITEMS'] ?? null) ? $arResult['ITEMS'] : [] as $item) {
    if (!is_array($item)) {
        continue;
    }
    $picture = $item['PREVIEW_PICTURE'] ?? null;
    $src = is_array($picture) ? trim((string) ($picture['SRC'] ?? '')) : '';
    if ($src === '') {
        continue;
    }
    $text = trim((string) ($item['PREVIEW_TEXT'] ?? ''));
    if ($text === '') {
        $text = trim((string) ($item['NAME'] ?? ''));
    }
    $link = trim((string) ($item['PROPERTIES']['LINK']['VALUE'] ?? ''));
    $href = '';
    $sitePath = str_starts_with($link, '/') && !str_starts_with($link, '//');
    $absolute = preg_match('#^https?://#i', $link) === 1;
    if ($link !== '' && !preg_match('/\s/', $link) && ($sitePath || $absolute)) {
        $href = $link;
    }
    $slides[] = [
        'src' => $src,
        'text' => $text,
        'href' => $href,
    ];
}
if ($slides === []) {
    return;
}
?>
<section class="swiper hero-swiper" aria-label="<?= htmlspecialcharsbx(GetMessage('BELVEB_HOME_HERO_LABEL')) ?>">
    <div class="swiper-wrapper">
        <?php foreach ($slides as $slide) { ?>
            <?php if ($slide['href'] !== '') { ?>
                <a class="swiper-slide" href="<?= htmlspecialcharsbx($slide['href']) ?>">
            <?php } else { ?>
                <div class="swiper-slide">
            <?php } ?>
                    <img src="<?= htmlspecialcharsbx($slide['src']) ?>" alt="">
                    <?php if ($slide['text'] !== '') { ?>
                        <div class="hero-copy">
                            <h1 class="hero-title whitespace-pre-line"><?= htmlspecialcharsbx($slide['text']) ?></h1>
                        </div>
                    <?php } ?>
            <?php if ($slide['href'] !== '') { ?>
                </a>
            <?php } else { ?>
                </div>
            <?php } ?>
        <?php } ?>
    </div>
    <div class="hero-pagination swiper-pagination"></div>
</section>
