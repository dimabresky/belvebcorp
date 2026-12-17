<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */
/** @var CBitrixComponentTemplate $this */

$icons = $this->__component->getPath() . '/images';
$state = (string) ($arResult['state'] ?? 'empty');
$meals = is_array($arResult['meals'] ?? null) ? $arResult['meals'] : [];
$active = (string) ($arResult['active'] ?? 'breakfast');
$when = '';
if ($state === 'ready' && isset($meals[$active]['from'], $meals[$active]['to']) && $meals[$active]['from'] !== '') {
    $when = ($active === 'lunch' ? 'Обед' : 'Завтрак') . ' ' . $meals[$active]['from'] . '-' . $meals[$active]['to'];
}
$open = $state !== 'empty';
$dishName = static function (array $item) use ($icons): void {
    $name = (string) ($item['name'] ?? '');
    $composition = (string) ($item['composition'] ?? '');
    $break = $composition !== '' ? mb_strrpos($name, ' ') : false;
    $head = $break === false ? $name : mb_substr($name, 0, $break + 1);
    $tail = $break === false ? '' : mb_substr($name, $break + 1);
    ?>
    <p class="belveb-canteen__dish-name"><?php
        $info = '';
        if ($composition !== '') {
            $info = ' <span class="dish-info"><button type="button" class="belveb-canteen__info" aria-label="' . htmlspecialcharsbx($composition) . '"><img src="' . htmlspecialcharsbx($icons) . '/info.svg" width="15" height="15" alt=""></button><span class="dish-info-tip">' . htmlspecialcharsbx($composition) . '</span></span>';
        }
        if ($tail !== '') {
            echo htmlspecialcharsbx($head) . '<span class="belveb-canteen__dish-end">' . htmlspecialcharsbx($tail) . $info . '</span>';
        } else {
            echo htmlspecialcharsbx($head) . $info;
        }
    ?></p>
    <?php
};
?>
<section class="page-sidebar-view canteen sidebar-block card belveb-canteen"<?= $open ? ' data-open' : '' ?> data-canteen>
    <h2 class="belveb-canteen__title">
        <button type="button" class="canteen-toggle sidebar-block-toggle belveb-canteen__title-link" aria-expanded="<?= $open ? 'true' : 'false' ?>" aria-controls="canteen-panel">
            <span><?= GetMessage('BELVEB_CANTEEN_TITLE') ?></span>
            <img class="canteen-chevron" src="<?= belvebTemplateImage('icon-chevron-menu.svg') ?>" width="20" height="20" alt="">
        </button>
    </h2>
    <div class="canteen-panel" id="canteen-panel">
        <div class="canteen-panel__body">
        <p class="belveb-canteen__meta" data-canteen-meta>
            <span><?= htmlspecialcharsbx((string) ($arResult['day'] ?? '')) ?></span>
            <?php if ($when !== '') { ?>
                <img class="belveb-canteen__dot" src="<?= htmlspecialcharsbx($icons) ?>/dot.svg" width="4" height="4" alt="">
                <span data-canteen-when><?= htmlspecialcharsbx($when) ?></span>
            <?php } ?>
        </p>
        <?php if ($state === 'error') { ?>
            <div class="belveb-canteen__notice">
                <div class="belveb-canteen__notice-copy">
                    <span class="belveb-canteen__badge belveb-canteen__badge--alert">
                        <img src="<?= htmlspecialcharsbx($icons) ?>/alert.svg" width="30" height="30" alt="">
                    </span>
                    <div class="belveb-canteen__notice-textwrap">
                        <p class="belveb-canteen__notice-title"><?= GetMessage('BELVEB_CANTEEN_ERROR_TITLE') ?></p>
                        <p class="belveb-canteen__notice-text"><?= GetMessage('BELVEB_CANTEEN_ERROR_TEXT') ?></p>
                    </div>
                </div>
                <button type="button" class="belveb-canteen__retry" data-canteen-reload><?= GetMessage('BELVEB_CANTEEN_RETRY') ?></button>
            </div>
        <?php } elseif ($state === 'empty') { ?>
            <div class="belveb-canteen__notice belveb-canteen__notice--empty">
                <div class="belveb-canteen__notice-copy">
                    <span class="belveb-canteen__badge">
                        <img src="<?= htmlspecialcharsbx($icons) ?>/clock.svg" width="30" height="30" alt="">
                    </span>
                    <div class="belveb-canteen__notice-textwrap">
                        <p class="belveb-canteen__notice-title"><?= GetMessage('BELVEB_CANTEEN_EMPTY_TITLE') ?></p>
                        <p class="belveb-canteen__notice-text"><?= GetMessage('BELVEB_CANTEEN_EMPTY_TEXT') ?></p>
                    </div>
                </div>
            </div>
        <?php } else { ?>
            <div class="belveb-canteen__available">
                <p class="belveb-canteen__available-title"><?= GetMessage('BELVEB_CANTEEN_AVAILABLE') ?></p>
                <div class="belveb-canteen__tabs" role="tablist">
                    <?php foreach (['breakfast' => 'BELVEB_CANTEEN_BREAKFAST', 'lunch' => 'BELVEB_CANTEEN_LUNCH'] as $code => $phrase) {
                        $meal = $meals[$code] ?? ['from' => '', 'to' => ''];
                        ?>
                        <button type="button" class="belveb-canteen__tab<?= $code === $active ? ' is-active' : '' ?>" role="tab" aria-selected="<?= $code === $active ? 'true' : 'false' ?>" data-canteen-tab="<?= $code ?>" data-label="<?= $code === 'lunch' ? 'Обед' : 'Завтрак' ?>" data-from="<?= htmlspecialcharsbx((string) $meal['from']) ?>" data-to="<?= htmlspecialcharsbx((string) $meal['to']) ?>">
                            <span><?= GetMessage($phrase) ?></span>
                            <span><?= htmlspecialcharsbx((string) $meal['from']) ?> - <?= htmlspecialcharsbx((string) $meal['to']) ?></span>
                        </button>
                    <?php } ?>
                </div>
            </div>
            <div class="belveb-canteen__list">
            <?php
            $alldayGroups = is_array($arResult['allday']['groups'] ?? null) ? $arResult['allday']['groups'] : [];
            foreach (['breakfast', 'lunch'] as $code) {
                $groups = [];
                foreach ($meals[$code]['groups'] ?? [] as $group) {
                    if (!is_array($group)) {
                        continue;
                    }
                    $groups[(string) ($group['category'] ?? '')] = $group;
                }
                foreach ($alldayGroups as $group) {
                    if (!is_array($group)) {
                        continue;
                    }
                    $category = (string) ($group['category'] ?? '');
                    if (isset($groups[$category])) {
                        $groups[$category]['items'] = array_merge(
                            $groups[$category]['items'] ?? [],
                            is_array($group['items'] ?? null) ? $group['items'] : []
                        );
                        continue;
                    }
                    $groups[$category] = $group;
                }
                ?>
                <div class="belveb-canteen__meal<?= $code === $active ? ' is-active' : '' ?>" data-canteen-meal="<?= $code ?>">
                    <?php foreach ($groups as $group) {
                        $items = is_array($group['items'] ?? null) ? $group['items'] : [];
                        if ($items === []) {
                            continue;
                        }
                        $category = (string) ($group['category'] ?? '');
                        $last = count($items) - 1;
                        if ($category !== '' && $category !== 'Блюда') { ?>
                            <p class="belveb-canteen__available-title belveb-canteen__category"><?= htmlspecialcharsbx($category) ?></p>
                        <?php } ?>
                        <?php foreach ($items as $index => $item) { ?>
                            <div class="belveb-canteen__dish<?= $index === $last ? '' : ' belveb-canteen__dish--line' ?>">
                                <div>
                                    <?php $dishName($item); ?>
                                    <?php if ($item['weight'] !== '') { ?>
                                        <p class="belveb-canteen__dish-weight"><?= htmlspecialcharsbx($item['weight']) ?></p>
                                    <?php } ?>
                                </div>
                                <p class="belveb-canteen__dish-price"><?= htmlspecialcharsbx($item['price']) ?></p>
                            </div>
                        <?php } ?>
                    <?php } ?>
                </div>
            <?php } ?>
            </div>
            <a class="belveb-canteen__all" href="/canteen/"><?= GetMessage('BELVEB_CANTEEN_ALL') ?></a>
        <?php } ?>
        </div>
    </div>
</section>
