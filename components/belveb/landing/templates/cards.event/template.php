<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$title = \Belveb\Landing\Values::text($arResult['DATA']['title'] ?? '', 160);
$cards = [];
foreach (\Belveb\Landing\Values::rows($arResult['DATA']['items'] ?? [], 12) as $row) {
    $cardTitle = \Belveb\Landing\Values::text($row['title'] ?? '', 160);
    $text = \Belveb\Landing\Values::text($row['text'] ?? '', 2000);
    $image = \Belveb\Landing\Values::file($row['image'] ?? '');
    $peopleLabel = \Belveb\Landing\Values::text($row['people_label'] ?? '', 40);
    $people = \Belveb\Landing\Values::text($row['people'] ?? '', 80);
    $duration = \Belveb\Landing\Values::text($row['duration'] ?? '', 40);
    $heat = \Belveb\Landing\Values::text($row['heat'] ?? '', 40);
    $score = \Belveb\Landing\Values::text($row['score'] ?? '', 300);
    if ($cardTitle === '' && $text === '' && $image === '') {
        continue;
    }
    if ($peopleLabel === '') {
        $peopleLabel = (string) GetMessage('BELVEB_LANDING_EVENT_PEOPLE');
    } elseif (!str_ends_with($peopleLabel, ':')) {
        $peopleLabel .= ':';
    }
    $cards[] = [
        'TITLE' => $cardTitle,
        'TEXT' => $text,
        'IMAGE' => $image,
        'PEOPLE_LABEL' => $peopleLabel,
        'PEOPLE' => $people,
        'DURATION' => $duration,
        'HEAT' => $heat,
        'SCORE' => $score,
    ];
}
if ($title === '' && $cards === []) {
    return;
}
$icon = '/local/templates/belvebcorp/images/belvebvolna/';
?>
<section class="mt-10" data-belveb-event>
    <?php if ($title !== '') { ?>
        <h2><?= htmlspecialcharsbx($title) ?></h2>
    <?php } ?>
    <?php if ($cards !== []) { ?>
        <div class="belveb-event">
            <?php foreach ($cards as $card) { ?>
                <article class="belveb-event__item">
                    <?php if ($card['IMAGE'] !== '') { ?>
                        <div class="belveb-event__media">
                            <img src="<?= htmlspecialcharsbx($card['IMAGE']) ?>" alt="" width="360" height="185">
                        </div>
                    <?php } ?>
                    <div class="belveb-event__body">
                        <?php if ($card['TITLE'] !== '') { ?>
                            <h3><?= htmlspecialcharsbx($card['TITLE']) ?></h3>
                        <?php } ?>
                        <?php if ($card['TEXT'] !== '') { ?>
                            <p class="belveb-event__text"><?= htmlspecialcharsbx($card['TEXT']) ?></p>
                        <?php } ?>
                        <?php if ($card['PEOPLE'] !== '' || $card['DURATION'] !== '' || $card['HEAT'] !== '' || $card['SCORE'] !== '') { ?>
                            <div class="belveb-event__meta">
                                <?php if ($card['PEOPLE'] !== '') { ?>
                                    <p class="belveb-event__row">
                                        <span class="belveb-event__label">
                                            <img src="<?= $icon ?>event-people.svg" alt="" width="15" height="15">
                                            <?= htmlspecialcharsbx($card['PEOPLE_LABEL']) ?>
                                        </span>
                                        <span class="belveb-event__value"><?= htmlspecialcharsbx($card['PEOPLE']) ?></span>
                                    </p>
                                <?php } ?>
                                <?php if ($card['DURATION'] !== '') { ?>
                                    <p class="belveb-event__row">
                                        <span class="belveb-event__label">
                                            <img src="<?= $icon ?>event-clock.svg" alt="" width="15" height="15">
                                            <?= htmlspecialcharsbx((string) GetMessage('BELVEB_LANDING_EVENT_DURATION')) ?>
                                        </span>
                                        <span class="belveb-event__value"><?= htmlspecialcharsbx($card['DURATION']) ?></span>
                                    </p>
                                <?php } ?>
                                <?php if ($card['HEAT'] !== '') { ?>
                                    <p class="belveb-event__row">
                                        <span class="belveb-event__label">
                                            <img src="<?= $icon ?>event-flag.svg" alt="" width="15" height="15">
                                            <?= htmlspecialcharsbx((string) GetMessage('BELVEB_LANDING_EVENT_HEAT')) ?>
                                        </span>
                                        <span class="belveb-event__value"><?= htmlspecialcharsbx($card['HEAT']) ?></span>
                                    </p>
                                <?php } ?>
                                <?php if ($card['SCORE'] !== '') { ?>
                                    <p class="belveb-event__row">
                                        <span class="belveb-event__label"><?= htmlspecialcharsbx((string) GetMessage('BELVEB_LANDING_EVENT_SCORE')) ?></span>
                                        <span class="belveb-event__value"><?= htmlspecialcharsbx($card['SCORE']) ?></span>
                                    </p>
                                <?php } ?>
                            </div>
                        <?php } ?>
                    </div>
                </article>
            <?php } ?>
        </div>
    <?php } ?>
</section>
