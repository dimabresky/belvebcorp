<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$data = is_array($arResult['DATA'] ?? null) ? $arResult['DATA'] : [];
$source = is_array($data['groups'] ?? null) ? $data['groups'] : [];
$hrefOf = static function (mixed $value): string {
    $href = \Belveb\Landing\Values::link($value);
    if ($href !== '') {
        return $href;
    }
    if (!is_string($value)) {
        return '';
    }
    $value = trim($value);

    return preg_match('/^tel:\+[0-9]{7,15}$/', $value) === 1 ? $value : '';
};
$groups = [];
foreach (array_slice($source, 0, 8) as $group) {
    if (!is_array($group)) {
        continue;
    }
    $items = [];
    $rows = is_array($group['items'] ?? null) ? $group['items'] : [];
    foreach (array_slice($rows, 0, 8) as $row) {
        if (!is_array($row)) {
            continue;
        }
        $text = \Belveb\Landing\Values::text($row['text'] ?? '', 160);
        if ($text === '') {
            continue;
        }
        $items[] = [
            'text' => $text,
            'color' => \Belveb\Landing\Values::color($row['text_color'] ?? ''),
            'icon' => \Belveb\Landing\Values::file($row['icon'] ?? ''),
            'href' => $hrefOf($row['link'] ?? ''),
        ];
    }
    $title = \Belveb\Landing\Values::text($group['title'] ?? '', 160);
    if ($title === '' && $items === []) {
        continue;
    }
    $groups[] = [
        'title' => $title,
        'color' => \Belveb\Landing\Values::color($group['title_color'] ?? ''),
        'inline' => in_array($group['inline'] ?? false, [true, 1, '1', 'Y'], true),
        'items' => $items,
    ];
}
if ($groups === []) {
    return;
}
?>
<section class="belveb-contacts" data-belveb-contacts>
    <?php foreach ($groups as $group) { ?>
        <div class="belveb-contacts__group<?= $group['inline'] ? ' belveb-contacts__group--inline' : '' ?>">
            <?php if ($group['title'] !== '') { ?>
                <p class="belveb-contacts__title"<?= $group['color'] !== '' ? ' style="color:' . htmlspecialcharsbx($group['color']) . '"' : '' ?>><?= htmlspecialcharsbx($group['title']) ?></p>
            <?php } ?>
            <?php if ($group['items'] !== []) { ?>
                <?php if ($group['inline']) { ?>
                    <?php foreach ($group['items'] as $item) { ?>
                        <p class="belveb-contacts__value"<?= $item['color'] !== '' ? ' style="color:' . htmlspecialcharsbx($item['color']) . '"' : '' ?>><?= htmlspecialcharsbx($item['text']) ?></p>
                    <?php } ?>
                <?php } else { ?>
                    <ul class="belveb-contacts__list">
                        <?php foreach ($group['items'] as $item) {
                            $color = $item['color'] !== '' ? ' style="color:' . htmlspecialcharsbx($item['color']) . '"' : '';
                            ?>
                            <li class="belveb-contacts__row">
                                <?php if ($item['icon'] !== '') { ?>
                                    <img src="<?= htmlspecialcharsbx($item['icon']) ?>" alt="" width="17" height="17">
                                <?php } ?>
                                <?php if ($item['href'] !== '') { ?>
                                    <a href="<?= htmlspecialcharsbx($item['href']) ?>"<?= $color ?>><?= htmlspecialcharsbx($item['text']) ?></a>
                                <?php } else { ?>
                                    <span<?= $color ?>><?= htmlspecialcharsbx($item['text']) ?></span>
                                <?php } ?>
                            </li>
                        <?php } ?>
                    </ul>
                <?php } ?>
            <?php } ?>
        </div>
    <?php } ?>
</section>
