<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$data = is_array($arResult['DATA'] ?? null) ? $arResult['DATA'] : [];
$title = \Belveb\Landing\Values::text($data['title'] ?? '', 120);
$subtitle = \Belveb\Landing\Values::text($data['subtitle'] ?? '', 240);
$highlight = (string) ($data['highlight'] ?? 'min');
if (!in_array($highlight, ['min', 'max'], true)) {
    $highlight = 'min';
}
$items = [];
foreach (\Belveb\Landing\Values::rows($data['items'] ?? [], 8) as $row) {
    $name = \Belveb\Landing\Values::text($row['name'] ?? '', 80);
    $chart = \Belveb\Landing\Values::text($row['chart'] ?? '', 40);
    $value = (int) ($row['value'] ?? 5);
    if ($value < 1) {
        $value = 1;
    }
    if ($value > 10) {
        $value = 10;
    }
    if ($name === '' && $chart === '') {
        continue;
    }
    if ($chart === '') {
        $chart = $name;
    }
    $plain = trim((string) preg_replace('/^[^\p{L}\p{N}]+/u', '', $name));
    if ($plain === '') {
        $plain = $name !== '' ? $name : $chart;
    }
    $items[] = [
        'NAME' => $name !== '' ? $name : $chart,
        'CHART' => $chart,
        'VALUE' => $value,
        'PLAIN' => $plain,
    ];
}
if ($title === '' && $subtitle === '' && $items === []) {
    return;
}
$count = count($items);
$cx = 159;
$cy = 128;
$radius = 99;
$extreme = null;
$extremeIndexes = [];
foreach ($items as $index => $item) {
    $value = $item['VALUE'];
    if ($extreme === null || ($highlight === 'max' ? $value > $extreme : $value < $extreme)) {
        $extreme = $value;
        $extremeIndexes = [$index];
    } elseif ($value === $extreme) {
        $extremeIndexes[] = $index;
    }
}
$many = count($extremeIndexes) > 1;
$phraseKey = $highlight === 'max'
    ? ($many ? 'BELVEB_LANDING_BALANCE_MAX_MANY' : 'BELVEB_LANDING_BALANCE_MAX')
    : ($many ? 'BELVEB_LANDING_BALANCE_MIN_MANY' : 'BELVEB_LANDING_BALANCE_MIN');
$phraseParts = explode('#NAME#', (string) GetMessage($phraseKey), 2);
$quotedHtml = [];
$quotedPlain = [];
foreach ($extremeIndexes as $index) {
    $plainName = $items[$index]['PLAIN'] ?? '';
    $quotedHtml[] = '«<strong>' . htmlspecialcharsbx($plainName) . '</strong>»';
    $quotedPlain[] = '«' . $plainName . '»';
}
if ($many) {
    $lastHtml = array_pop($quotedHtml);
    $lastPlain = array_pop($quotedPlain);
    $nameHtml = implode(', ', $quotedHtml) . ' и ' . $lastHtml;
    $namePlain = implode(', ', $quotedPlain) . ' и ' . $lastPlain;
} elseif ($extremeIndexes !== []) {
    $nameHtml = '<strong>' . htmlspecialcharsbx($items[$extremeIndexes[0]]['PLAIN']) . '</strong>';
    $namePlain = $items[$extremeIndexes[0]]['PLAIN'];
} else {
    $nameHtml = '';
    $namePlain = '';
}
$phraseHtml = htmlspecialcharsbx($phraseParts[0] ?? '') . $nameHtml . htmlspecialcharsbx($phraseParts[1] ?? '');
$phrasePlain = ($phraseParts[0] ?? '') . $namePlain . ($phraseParts[1] ?? '');
$point = static function (int $index, float $distance) use ($count, $cx, $cy): string {
    $angle = -M_PI / 2 + (2 * M_PI * $index) / $count;
    return round($cx + cos($angle) * $distance, 1) . ',' . round($cy + sin($angle) * $distance, 1);
};
$names = [];
foreach ($items as $item) {
    $names[] = $item['PLAIN'];
}
?>
<section
    class="belveb-balance"
    data-belveb-balance
    data-highlight="<?= htmlspecialcharsbx($highlight) ?>"
    data-phrase-min="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_LANDING_BALANCE_MIN')) ?>"
    data-phrase-min-many="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_LANDING_BALANCE_MIN_MANY')) ?>"
    data-phrase-max="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_LANDING_BALANCE_MAX')) ?>"
    data-phrase-max-many="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_LANDING_BALANCE_MAX_MANY')) ?>"
    data-names="<?= htmlspecialcharsbx((string) json_encode($names, JSON_UNESCAPED_UNICODE)) ?>"
>
    <?php if ($title !== '') { ?>
        <h2><?= htmlspecialcharsbx($title) ?></h2>
    <?php } ?>
    <?php if ($subtitle !== '') { ?>
        <p class="belveb-balance__subtitle"><?= htmlspecialcharsbx($subtitle) ?></p>
    <?php } ?>
    <?php if ($count > 0) { ?>
        <div class="belveb-balance__card">
            <div class="belveb-balance__rows">
                <?php foreach ($items as $item) {
                    $fill = round((($item['VALUE'] - 1) / 9) * 100, 2);
                    ?>
                    <label class="belveb-balance__row">
                        <span class="belveb-balance__meta">
                            <span class="belveb-balance__name"><?= htmlspecialcharsbx($item['NAME']) ?></span>
                            <span class="belveb-balance__score" data-belveb-balance-score><?= $item['VALUE'] ?></span>
                        </span>
                        <input
                            class="belveb-balance__range"
                            type="range"
                            min="1"
                            max="10"
                            step="1"
                            value="<?= $item['VALUE'] ?>"
                            style="--fill: <?= $fill ?>%"
                            data-belveb-balance-range
                            aria-label="<?= htmlspecialcharsbx(str_replace('#NAME#', $item['PLAIN'], (string) GetMessage('BELVEB_LANDING_BALANCE_RANGE'))) ?>"
                        >
                    </label>
                <?php } ?>
            </div>
            <?php if ($count >= 2) { ?>
                <div class="belveb-balance__chart">
                    <svg class="belveb-balance__plot" xmlns="http://www.w3.org/2000/svg" width="317" height="256" viewBox="0 0 317 256" role="img" aria-label="<?= htmlspecialcharsbx($title !== '' ? $title : $phrasePlain) ?>">
                        <?php for ($level = 2; $level <= 10; $level += 2) {
                            $ring = [];
                            for ($index = 0; $index < $count; $index++) {
                                $ring[] = $point($index, $radius * $level / 10);
                            }
                            ?>
                            <polygon points="<?= htmlspecialcharsbx(implode(' ', $ring)) ?>" fill="none" stroke="#e2e8f0" stroke-width="1.16"></polygon>
                        <?php } ?>
                        <?php for ($index = 0; $index < $count; $index++) { ?>
                            <line x1="<?= $cx ?>" y1="<?= $cy ?>" x2="<?= htmlspecialcharsbx(explode(',', $point($index, $radius))[0]) ?>" y2="<?= htmlspecialcharsbx(explode(',', $point($index, $radius))[1]) ?>" stroke="#e2e8f0" stroke-width="1.16"></line>
                        <?php } ?>
                        <?php
                        $shape = [];
                        for ($index = 0; $index < $count; $index++) {
                            $shape[] = $point($index, $radius * $items[$index]['VALUE'] / 10);
                        }
                        ?>
                        <polygon data-belveb-balance-shape points="<?= htmlspecialcharsbx(implode(' ', $shape)) ?>" fill="rgba(97, 119, 243, 0.35)" stroke="#6177f3" stroke-width="2.33" stroke-linejoin="round"></polygon>
                        <?php for ($index = 0; $index < $count; $index++) {
                            $angle = -M_PI / 2 + (2 * M_PI * $index) / $count;
                            $cos = cos($angle);
                            $anchor = $cos > 0.35 ? 'start' : ($cos < -0.35 ? 'end' : 'middle');
                            $gap = abs($cos) > 0.35 ? 6 : 16;
                            $x = round($cx + $cos * ($radius + $gap), 1);
                            $y = round($cy + sin($angle) * ($radius + $gap), 1);
                            ?>
                            <text x="<?= $x ?>" y="<?= $y ?>" text-anchor="<?= $anchor ?>" dominant-baseline="middle" fill="#333740" font-size="13"><?= htmlspecialcharsbx($items[$index]['CHART']) ?></text>
                        <?php } ?>
                    </svg>
                    <p class="belveb-balance__note" data-belveb-balance-note><?= $phraseHtml ?></p>
                </div>
            <?php } ?>
        </div>
    <?php } ?>
</section>
