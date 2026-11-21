<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */

$slides = [];
foreach (is_array($arResult['ITEMS'] ?? null) ? $arResult['ITEMS'] : [] as $item) {
    if (!is_array($item)) {
        continue;
    }
    $picture = $item['DETAIL_PICTURE'] ?? null;
    $src = is_array($picture) ? trim((string) ($picture['SRC'] ?? '')) : '';
    $videoId = (int) ($item['PROPERTIES']['VIDEO']['VALUE'] ?? 0);
    $video = $videoId > 0 ? trim((string) \CFile::GetPath($videoId)) : '';
    if ($video === '' && $src === '') {
        continue;
    }
    $title = trim((string) ($item['~NAME'] ?? $item['NAME'] ?? ''));
    $detailSource = (string) ($item['~DETAIL_TEXT'] ?? $item['DETAIL_TEXT'] ?? '');
    $detailSource = preg_replace('/<br\s*\/?>/i', "\n", $detailSource) ?? $detailSource;
    $detailSource = preg_replace('/<\/p>/i', "\n", $detailSource) ?? $detailSource;
    $detail = trim(html_entity_decode(strip_tags($detailSource), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    $link = trim((string) ($item['PROPERTIES']['LINK']['VALUE'] ?? ''));
    $href = '';
    $sitePath = str_starts_with($link, '/') && !str_starts_with($link, '//');
    $absolute = preg_match('#^https?://#i', $link) === 1;
    if ($link !== '' && !preg_match('/\s/', $link) && ($sitePath || $absolute)) {
        $href = $link;
    }
    $slides[] = [
        'src' => $src,
        'video' => $video,
        'title' => $title,
        'detail' => $detail,
        'href' => $href,
    ];
}
if ($slides === []) {
    return;
}

$this->addExternalCss(SITE_TEMPLATE_PATH . '/js/swiper/swiper-bundle.min.css');
$this->addExternalJs(SITE_TEMPLATE_PATH . '/js/swiper/swiper-bundle.min.js');
?>
<section class="swiper hero-swiper" aria-label="<?= htmlspecialcharsbx(GetMessage('BELVEB_HOME_HERO_LABEL')) ?>">
    <div class="swiper-wrapper">
        <?php foreach ($slides as $slide) { ?>
            <?php
            $slideClass = 'swiper-slide';
            if ($slide['video'] !== '') {
                $slideClass .= ' hero-slide-video';
            }
            ?>
            <?php if ($slide['href'] !== '') { ?>
                <a class="<?= $slideClass ?>" href="<?= htmlspecialcharsbx($slide['href']) ?>">
            <?php } else { ?>
                <div class="<?= $slideClass ?>">
            <?php } ?>
                    <?php if ($slide['video'] !== '') { ?>
                        <video src="<?= htmlspecialcharsbx($slide['video']) ?>" autoplay muted loop playsinline></video>
                        <span class="hero-video-loader" aria-hidden="true"></span>
                    <?php } else { ?>
                        <img src="<?= htmlspecialcharsbx($slide['src']) ?>" alt="">
                    <?php } ?>
                    <?php if ($slide['video'] === '' && ($slide['title'] !== '' || $slide['detail'] !== '')) { ?>
                        <div class="hero-copy">
                            <?php if ($slide['title'] !== '') { ?>
                                <p class="hero-title whitespace-pre-line"><?= htmlspecialcharsbx($slide['title']) ?></p>
                            <?php } ?>
                            <?php if ($slide['detail'] !== '') { ?>
                                <p class="mt-[10px] whitespace-pre-line text-[20px] font-medium leading-5 tracking-[-0.8px]"><?= htmlspecialcharsbx($slide['detail']) ?></p>
                            <?php } ?>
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
