<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$data = is_array($arResult['DATA'] ?? null) ? $arResult['DATA'] : [];
$title = \Belveb\Landing\Values::text($data['title'] ?? '', 180);
$items = [];
$index = 0;
foreach (\Belveb\Landing\Values::rows($data['items'] ?? [], 8) as $row) {
    $index++;
    $name = \Belveb\Landing\Values::text($row['name'] ?? '', 80);
    $note = \Belveb\Landing\Values::text($row['note'] ?? '', 240);
    $text = \Belveb\Landing\Values::text($row['text'] ?? '', 2000);
    $linkText = \Belveb\Landing\Values::text($row['link_text'] ?? '', 80);
    $link = \Belveb\Landing\Values::link($row['link'] ?? '');
    $sort = \Belveb\Landing\Values::text($row['sort'] ?? '', 8);
    if ($name === '' && $text === '') {
        continue;
    }
    if ($linkText === '' || $link === '') {
        $linkText = '';
        $link = '';
    }
    $items[] = [
        'SORT' => preg_match('/^\d+$/', $sort) === 1 ? (int) $sort : PHP_INT_MAX,
        'INDEX' => $index,
        'NAME' => $name,
        'NOTE' => $note,
        'TEXT' => $text,
        'LINK_TEXT' => $linkText,
        'LINK' => $link,
        'STYLE' => \Belveb\Landing\Values::vars([
            '--item-bg' => $row['bg'] ?? '',
            '--name-color' => $row['name_color'] ?? '',
            '--note-color' => $row['note_color'] ?? '',
            '--text-color' => $row['text_color'] ?? '',
        ]),
        'LINK_STYLE' => \Belveb\Landing\Values::vars([
            '--link-color' => $row['link_color'] ?? '',
        ]),
    ];
}
usort(
    $items,
    static fn (array $left, array $right): int => $left['SORT'] <=> $right['SORT'] ?: $left['INDEX'] <=> $right['INDEX']
);
if ($title === '' && $items === []) {
    return;
}
?>
<section class="about-ratings">
    <?php if ($title !== '') { ?>
        <h2 class="about-ratings__title"><?= htmlspecialcharsbx($title) ?></h2>
    <?php } ?>
    <?php if ($items !== []) { ?>
        <div class="about-ratings__list">
            <?php foreach ($items as $item) { ?>
                <article class="about-ratings__item"<?= $item['STYLE'] ?>>
                    <?php if ($item['NAME'] !== '') { ?>
                        <h3><?= htmlspecialcharsbx($item['NAME']) ?></h3>
                    <?php } ?>
                    <?php if ($item['NOTE'] !== '') { ?>
                        <p class="about-ratings__note"><?= htmlspecialcharsbx($item['NOTE']) ?></p>
                    <?php } ?>
                    <?php if ($item['TEXT'] !== '') { ?>
                        <p><?= nl2br(htmlspecialcharsbx($item['TEXT']), false) ?></p>
                    <?php } ?>
                    <?php if ($item['LINK_TEXT'] !== '') {
                        $external = preg_match('~^https?://~i', $item['LINK']) === 1;
                        ?>
                        <a class="about-ratings__link" href="<?= htmlspecialcharsbx($item['LINK']) ?>"<?= $item['LINK_STYLE'] ?><?php if ($external) { ?> target="_blank" rel="noopener noreferrer"<?php } ?>><?= htmlspecialcharsbx($item['LINK_TEXT']) ?><svg width="15" height="15" viewBox="0 0 15 15" fill="none" aria-hidden="true"><path d="M2.5 7.5H12.5M8.75 3.75L12.5 7.5L8.75 11.25" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg></a>
                    <?php } ?>
                </article>
            <?php } ?>
        </div>
    <?php } ?>
</section>
