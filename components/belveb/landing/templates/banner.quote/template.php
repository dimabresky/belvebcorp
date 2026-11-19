<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$data = is_array($arResult['DATA'] ?? null) ? $arResult['DATA'] : [];
$title = \Belveb\Landing\Values::text($data['title'] ?? '', 180);
$text = \Belveb\Landing\Values::text($data['text'] ?? '', 2000);
if ($title === '' && $text === '') {
    return;
}
?>
<section class="belveb-quote">
    <?php if ($title !== '') { ?>
        <h2 class="belveb-quote__title"><?= htmlspecialcharsbx($title) ?></h2>
    <?php } ?>
    <?php if ($text !== '') { ?>
        <blockquote class="belveb-quote__card">
            <span class="belveb-quote__mark" aria-hidden="true">
                <svg width="36" height="32" viewBox="0 0 36 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M35.332 7.03125C35.332 8.64258 34.6143 11.7773 33.1787 16.4355C31.7725 21.0645 30.5713 25.9277 29.5752 31.0254H26.543C25.5176 25.9277 24.3018 21.0645 22.8955 16.4355C21.4893 11.7773 20.7861 8.64258 20.7861 7.03125C20.7861 5.15625 21.416 3.51562 22.6758 2.10938C23.9355 0.703125 25.7373 0 28.0811 0C30.3662 0 32.1387 0.703125 33.3984 2.10938C34.6875 3.51562 35.332 5.15625 35.332 7.03125ZM14.5459 7.03125C14.5459 8.64258 13.8281 11.7773 12.3926 16.4355C10.9863 21.0645 9.78516 25.9277 8.78906 31.0254H5.75684C4.73145 25.9277 3.51562 21.0645 2.10938 16.4355C0.703125 11.7773 0 8.64258 0 7.03125C0 5.15625 0.629883 3.51562 1.88965 2.10938C3.14941 0.703125 4.95117 0 7.29492 0C9.58008 0 11.3525 0.703125 12.6123 2.10938C13.9014 3.51562 14.5459 5.15625 14.5459 7.03125Z" fill="#E4E8FD"/>
                </svg>
            </span>
            <p><?= nl2br(htmlspecialcharsbx($text), false) ?></p>
        </blockquote>
    <?php } ?>
</section>