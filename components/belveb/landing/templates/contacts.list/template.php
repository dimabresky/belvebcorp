<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$data = is_array($arResult['DATA'] ?? null) ? $arResult['DATA'] : [];
$lead = \Belveb\Landing\Values::text($data['text'] ?? '', 500);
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

    if (preg_match('/^tel:\+[0-9]{7,15}$/', $value) === 1) {
        return $value;
    }

    return preg_match('/^mailto:[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}$/', $value) === 1 ? $value : '';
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
    $image = \Belveb\Landing\Values::file($group['image'] ?? '');
    if ($title === '' && $items === [] && $image === '') {
        continue;
    }
    $groups[] = [
        'title' => $title,
        'color' => \Belveb\Landing\Values::color($group['title_color'] ?? ''),
        'inline' => in_array($group['inline'] ?? false, [true, 1, '1', 'Y'], true),
        'image' => $image,
        'items' => $items,
    ];
}
if ($lead === '' && $groups === []) {
    return;
}
?>
<section class="belveb-contacts" data-belveb-contacts>
    <?php if ($lead !== '') { ?>
        <p class="belveb-contacts__lead"><?= htmlspecialcharsbx($lead) ?></p>
    <?php } ?>
    <?php foreach ($groups as $group) {
        $person = $group['image'] !== '';
        $notes = [];
        $lines = $group['items'];
        if ($person) {
            $lines = [];
            foreach ($group['items'] as $item) {
                // Ссылка остаётся контактом и без иконки. Без ссылки это подпись: должность или отдел.
                if ($item['icon'] === '' && $item['href'] === '') {
                    $notes[] = $item;
                } else {
                    $lines[] = $item;
                }
            }
        }
        ?>
        <div class="belveb-contacts__group<?= $group['inline'] ? ' belveb-contacts__group--inline' : '' ?><?= $person ? ' belveb-contacts__group--person' : '' ?>">
            <?php if ($person) { ?>
                <img class="belveb-contacts__photo" src="<?= htmlspecialcharsbx($group['image']) ?>" width="85" height="85" alt="">
                <div class="belveb-contacts__body">
                    <?php if ($group['title'] !== '' || $notes !== []) { ?>
                        <div class="belveb-contacts__identity">
                            <?php if ($group['title'] !== '') { ?>
                                <p class="belveb-contacts__title"<?= $group['color'] !== '' ? ' style="color:' . htmlspecialcharsbx($group['color']) . '"' : '' ?>><?= htmlspecialcharsbx($group['title']) ?></p>
                            <?php } ?>
                            <?php if ($notes !== []) { ?>
                                <div class="belveb-contacts__meta">
                                    <?php foreach ($notes as $note) { ?>
                                        <p class="belveb-contacts__note"<?= $note['color'] !== '' ? ' style="color:' . htmlspecialcharsbx($note['color']) . '"' : '' ?>><?= htmlspecialcharsbx($note['text']) ?></p>
                                    <?php } ?>
                                </div>
                            <?php } ?>
                        </div>
                    <?php } ?>
            <?php } elseif ($group['title'] !== '') { ?>
                <p class="belveb-contacts__title"<?= $group['color'] !== '' ? ' style="color:' . htmlspecialcharsbx($group['color']) . '"' : '' ?>><?= htmlspecialcharsbx($group['title']) ?></p>
            <?php } ?>
            <?php if ($lines !== []) { ?>
                <?php if (!$group['inline'] || $person) { ?>
                    <ul class="belveb-contacts__list">
                <?php } ?>
                <?php foreach ($lines as $item) {
                    $color = $item['color'] !== '' ? ' style="color:' . htmlspecialcharsbx($item['color']) . '"' : '';
                    $tag = !$group['inline'] || $person ? 'li' : 'p';
                    ?>
                    <<?= $tag ?> class="<?= !$group['inline'] || $person ? 'belveb-contacts__row' : 'belveb-contacts__value' ?>">
                        <?php if ($item['icon'] !== '') { ?>
                            <img src="<?= htmlspecialcharsbx($item['icon']) ?>" alt="" width="17" height="17">
                        <?php } ?>
                        <?php if ($item['href'] !== '') { ?>
                            <a href="<?= htmlspecialcharsbx($item['href']) ?>"<?= $color ?>><?= htmlspecialcharsbx($item['text']) ?></a>
                        <?php } else { ?>
                            <span<?= $color ?>><?= htmlspecialcharsbx($item['text']) ?></span>
                        <?php } ?>
                    </<?= $tag ?>>
                <?php } ?>
                <?php if (!$group['inline'] || $person) { ?>
                    </ul>
                <?php } ?>
            <?php } ?>
            <?php if ($person) { ?>
                </div>
            <?php } ?>
        </div>
    <?php } ?>
</section>
