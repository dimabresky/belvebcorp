<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$data = is_array($arResult['DATA'] ?? null) ? $arResult['DATA'] : [];
$title = \Belveb\Landing\Values::text($data['title'] ?? '', 160);

$readDishes = static function (mixed $value): array {
    $dishes = [];
    foreach (\Belveb\Landing\Values::rows($value, 30) as $row) {
        $name = \Belveb\Landing\Values::text($row['name'] ?? '', 120);
        $text = \Belveb\Landing\Values::text($row['text'] ?? '', 500);
        if ($name === '' && $text === '') {
            continue;
        }
        $dishes[] = ['NAME' => $name, 'TEXT' => $text];
    }

    return $dishes;
};

$tabs = [];
foreach (\Belveb\Landing\Values::rows($data['tabs'] ?? [], 8) as $tab) {
    $name = \Belveb\Landing\Values::text($tab['name'] ?? '', 40);
    $meals = [];
    foreach (\Belveb\Landing\Values::rows($tab['meals'] ?? [], 6) as $meal) {
        $mealName = \Belveb\Landing\Values::text($meal['name'] ?? '', 40);
        $time = \Belveb\Landing\Values::text($meal['time'] ?? '', 40);
        $heading = \Belveb\Landing\Values::text($meal['heading'] ?? '', 80);
        $dishes = $readDishes($meal['dishes'] ?? []);
        if ($mealName === '' && $time === '' && $heading === '' && $dishes === []) {
            continue;
        }
        $meals[] = [
            'NAME' => $mealName,
            'TIME' => $time,
            'HEADING' => $heading,
            'DISHES' => $dishes,
        ];
    }
    if ($name === '' && $meals === []) {
        continue;
    }
    $tabs[] = ['NAME' => $name, 'MEALS' => $meals];
}
if ($title === '' && $tabs === []) {
    return;
}
$showDays = count($tabs) > 1;
?>
<section class="mt-10" data-menu>
    <?php if ($title !== '' || $showDays) { ?>
        <div class="belveb-menu__head">
            <?php if ($title !== '') { ?>
                <h2><?= htmlspecialcharsbx($title) ?></h2>
            <?php } ?>
            <?php if ($showDays) { ?>
                <div class="belveb-menu__days" role="tablist">
                    <?php foreach ($tabs as $index => $tab) { ?>
                        <button type="button" role="tab" data-menu-day="<?= (int) $index ?>"
                            aria-selected="<?= $index === 0 ? 'true' : 'false' ?>"><?= htmlspecialcharsbx($tab['NAME']) ?></button>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>
    <?php } ?>
    <?php foreach ($tabs as $index => $tab) { ?>
        <div data-menu-panel="<?= (int) $index ?>" <?= $index === 0 ? '' : ' class="hidden"' ?>>
            <?php if (count($tab['MEALS']) > 0) { ?>
                <div class="belveb-menu__meals" role="tablist">
                    <?php foreach ($tab['MEALS'] as $mealIndex => $meal) { ?>
                        <button type="button" role="tab" data-menu-meal="<?= (int) $mealIndex ?>"
                            aria-selected="<?= $mealIndex === 0 ? 'true' : 'false' ?>">
                            <?php if ($meal['NAME'] !== '') { ?>
                                <span class="belveb-menu__meal-name"><?= htmlspecialcharsbx($meal['NAME']) ?></span>
                            <?php } ?>
                            <?php if ($meal['TIME'] !== '') { ?>
                                <span class="belveb-menu__meal-time">
                                    <img src="/local/templates/belvebcorp/images/belvebvolna/menu-clock.svg" alt="" width="20"
                                        height="20">
                                    <?= htmlspecialcharsbx($meal['TIME']) ?>
                                </span>
                            <?php } ?>
                        </button>
                    <?php } ?>
                </div>
            <?php } ?>
            <?php foreach ($tab['MEALS'] as $mealIndex => $meal) { ?>
                <div data-menu-list="<?= (int) $mealIndex ?>" <?= $mealIndex === 0 ? '' : ' class="hidden"' ?>>
                    <?php if ($meal['HEADING'] !== '') { ?>
                        <h3><?= htmlspecialcharsbx($meal['HEADING']) ?></h3>
                    <?php } ?>
                    <?php if ($meal['DISHES'] !== []) { ?>
                        <div class="belveb-menu__card">
                            <?php foreach ($meal['DISHES'] as $dish) { ?>
                                <article class="belveb-menu__dish">
                                    <?php if ($dish['NAME'] !== '') { ?>
                                        <p class="belveb-menu__dish-name"><?= htmlspecialcharsbx($dish['NAME']) ?></p>
                                    <?php } ?>
                                    <?php if ($dish['TEXT'] !== '') { ?>
                                        <p class="belveb-menu__dish-text"><?= htmlspecialcharsbx($dish['TEXT']) ?></p>
                                    <?php } ?>
                                </article>
                            <?php } ?>
                        </div>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>
    <?php } ?>
</section>