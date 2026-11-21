<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */
/** @var CBitrixComponentTemplate $this */

$icons = $this->__component->getPath() . '/images';
$state = (string) ($arResult['state'] ?? 'empty');
$days = is_array($arResult['days'] ?? null) ? $arResult['days'] : [];
$several = count($days) > 1;

$render = static function (array $day) use ($icons): void {
    $meals = is_array($day['meals'] ?? null) ? $day['meals'] : [];
    $active = (string) ($day['active'] ?? 'breakfast');
    $allday = is_array($day['allday'] ?? null) ? $day['allday'] : ['items' => []];
    ?>
    <div class="belveb-menu__meals">
        <?php foreach (['breakfast' => 'BELVEB_CANTEEN_PAGE_BREAKFAST', 'lunch' => 'BELVEB_CANTEEN_PAGE_LUNCH'] as $code => $phrase) {
            $meal = $meals[$code] ?? [];
            $current = (string) ($meal['status'] ?? 'soon');
            ?>
            <button type="button" class="belveb-menu__meal<?= $code === $active ? ' is-active' : '' ?>" data-menu-meal="<?= $code ?>">
                <span class="belveb-menu__meal-copy">
                    <strong><?= GetMessage($phrase) ?></strong>
                    <span><img src="<?= htmlspecialcharsbx($icons) ?>/clock.svg" width="16" height="16" alt=""><?= htmlspecialcharsbx((string) ($meal['from'] ?? '')) ?> – <?= htmlspecialcharsbx((string) ($meal['to'] ?? '')) ?></span>
                </span>
                <?php if ($current === 'done') { ?>
                    <span class="belveb-menu__state belveb-menu__state--done"><?= GetMessage('BELVEB_CANTEEN_PAGE_DONE') ?></span>
                <?php } elseif ($current === 'now') { ?>
                    <span class="belveb-menu__state belveb-menu__state--now"><?= GetMessage('BELVEB_CANTEEN_PAGE_NOW') ?></span>
                <?php } ?>
            </button>
        <?php } ?>
    </div>
    <?php foreach (['breakfast', 'lunch'] as $code) {
        $groups = $meals[$code]['groups'] ?? [];
        ?>
        <div class="belveb-menu__board<?= $code === $active ? ' is-active' : '' ?>" data-menu-board="<?= $code ?>">
            <div class="belveb-menu__chips">
                <button type="button" class="is-active" data-menu-chip=""><?= GetMessage('BELVEB_CANTEEN_PAGE_ALL') ?></button>
                <?php foreach ($groups as $group) { ?>
                    <button type="button" data-menu-chip="<?= htmlspecialcharsbx($group['category']) ?>"><?= htmlspecialcharsbx($group['category']) ?></button>
                <?php } ?>
            </div>
            <?php foreach ($groups as $group) { ?>
                <section class="belveb-menu__group" data-menu-group="<?= htmlspecialcharsbx($group['category']) ?>">
                    <h2><?= htmlspecialcharsbx(mb_strtoupper($group['category'])) ?></h2>
                    <?php foreach ($group['items'] as $item) { ?>
                        <div class="belveb-menu__row">
                            <div>
                                <p><?= htmlspecialcharsbx($item['name']) ?></p>
                                <?php if ($item['composition'] !== '') { ?>
                                    <span><?= htmlspecialcharsbx($item['composition']) ?></span>
                                <?php } ?>
                            </div>
                            <span class="belveb-menu__weight"><?= htmlspecialcharsbx($item['weight']) ?></span>
                            <strong><?= htmlspecialcharsbx($item['price']) ?></strong>
                        </div>
                    <?php } ?>
                </section>
            <?php } ?>
        </div>
    <?php } ?>
    <?php if (($allday['items'] ?? []) !== []) { ?>
        <section class="belveb-menu__allday">
            <div class="belveb-menu__allday-head">
                <h2><?= GetMessage('BELVEB_CANTEEN_PAGE_ALLDAY') ?></h2>
                <?php if (($allday['from'] ?? '') !== '') { ?>
                    <span><img src="<?= htmlspecialcharsbx($icons) ?>/clock.svg" width="16" height="16" alt=""><?= htmlspecialcharsbx($allday['from']) ?> – <?= htmlspecialcharsbx($allday['to']) ?></span>
                <?php } ?>
            </div>
            <div class="belveb-menu__grid">
                <?php foreach ($allday['items'] as $item) { ?>
                    <div class="belveb-menu__row">
                        <div>
                            <p><?= htmlspecialcharsbx($item['name']) ?></p>
                            <?php if ($item['composition'] !== '') { ?>
                                <span><?= htmlspecialcharsbx($item['composition']) ?></span>
                            <?php } ?>
                        </div>
                        <span class="belveb-menu__weight"><?= htmlspecialcharsbx($item['weight']) ?></span>
                        <strong><?= htmlspecialcharsbx($item['price']) ?></strong>
                    </div>
                <?php } ?>
            </div>
        </section>
    <?php }
};
?>
<div class="belveb-menu" data-canteen-page>
    <?php if ($days === []) { ?>
        <p class="belveb-menu__empty"><?= GetMessage($state === 'error' ? 'BELVEB_CANTEEN_PAGE_ERROR' : 'BELVEB_CANTEEN_PAGE_EMPTY') ?></p>
    <?php } else { ?>
        <div class="belveb-menu__dates">
            <?php foreach ($days as $index => $day) { ?>
                <?php if ($several) { ?>
                    <button type="button" class="belveb-menu__date<?= $index === 0 ? ' is-active' : '' ?>" data-menu-day="<?= htmlspecialcharsbx((string) $day['key']) ?>">
                        <span><?= htmlspecialcharsbx((string) $day['caption']) ?></span>
                        <strong><?= htmlspecialcharsbx((string) $day['date']) ?></strong>
                    </button>
                <?php } else { ?>
                    <div class="belveb-menu__date">
                        <span><?= htmlspecialcharsbx((string) $day['caption']) ?></span>
                        <strong><?= htmlspecialcharsbx((string) $day['date']) ?></strong>
                    </div>
                <?php } ?>
            <?php } ?>
        </div>
        <?php foreach ($days as $index => $day) { ?>
            <div class="belveb-menu__day<?= $index === 0 ? ' is-active' : '' ?>" data-menu-panel="<?= htmlspecialcharsbx((string) $day['key']) ?>">
                <?php $render($day); ?>
            </div>
        <?php } ?>
    <?php } ?>
</div>
