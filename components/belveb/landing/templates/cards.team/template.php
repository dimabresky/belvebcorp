<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$initials = static function (string $name): string {
    $parts = preg_split('/\s+/u', trim($name)) ?: [];

    return \Belveb\User\Avatar::initials((string) ($parts[0] ?? ''), (string) ($parts[1] ?? ''));
};

$title = \Belveb\Landing\Values::text($arResult['DATA']['title'] ?? '', 160);
$cards = [];
foreach (\Belveb\Landing\Values::rows($arResult['DATA']['items'] ?? [], 12) as $row) {
    $cardTitle = \Belveb\Landing\Values::text($row['title'] ?? '', 160);
    $caption = \Belveb\Landing\Values::text($row['caption'] ?? '', 40);
    $name = \Belveb\Landing\Values::text($row['name'] ?? '', 120);
    $photo = \Belveb\Landing\Values::file($row['photo'] ?? '');
    $position = \Belveb\Landing\Values::text($row['position'] ?? '', 160);
    $place = \Belveb\Landing\Values::text($row['place'] ?? '', 160);
    $text = \Belveb\Landing\Values::text($row['text'] ?? '', 2000);
    $image = \Belveb\Landing\Values::file($row['image'] ?? '');
    if ($cardTitle === '' && $caption === '' && $name === '' && $photo === '' && $text === '' && $image === '') {
        continue;
    }
    $mark = $photo === '' ? $initials($name) : '';
    $pair = $mark !== '' ? \Belveb\User\Avatar::colorForName($name) : ['bg' => '', 'text' => ''];
    $cards[] = [
        'TITLE' => $cardTitle,
        'CAPTION' => $caption,
        'NAME' => $name,
        'PHOTO' => $photo,
        'MARK' => $mark,
        'COLOR' => $pair['bg'],
        'TEXT_COLOR' => $pair['text'],
        'POSITION' => $position,
        'PLACE' => $place,
        'TEXT' => $text,
        'IMAGE' => $image,
    ];
}
if ($title === '' && $cards === []) {
    return;
}
?>
<section class="mt-10" data-belveb-team>
    <?php if ($title !== '') { ?>
        <h2><?= htmlspecialcharsbx($title) ?></h2>
    <?php } ?>
    <?php if ($cards !== []) { ?>
        <div class="belveb-team">
            <?php foreach ($cards as $card) { ?>
                <article class="belveb-team__item">
                    <div class="belveb-team__body">
                        <?php if ($card['TITLE'] !== '') { ?>
                            <h3><?= htmlspecialcharsbx($card['TITLE']) ?></h3>
                        <?php } ?>
                        <div class="belveb-team__main">
                            <?php if ($card['CAPTION'] !== '' || $card['NAME'] !== '' || $card['PHOTO'] !== '') { ?>
                                <div class="belveb-team__captain">
                                    <?php if ($card['CAPTION'] !== '') { ?>
                                        <p class="belveb-team__caption"><?= htmlspecialcharsbx($card['CAPTION']) ?></p>
                                    <?php } ?>
                                    <?php if ($card['PHOTO'] !== '' || $card['MARK'] !== '' || $card['NAME'] !== '') { ?>
                                        <div class="belveb-team__person">
                                            <?php if ($card['PHOTO'] !== '') { ?>
                                                <span class="belveb-team__avatar">
                                                    <img src="<?= htmlspecialcharsbx($card['PHOTO']) ?>" alt="" width="85" height="85">
                                                </span>
                                            <?php } elseif ($card['MARK'] !== '') { ?>
                                                <span class="belveb-team__avatar"
                                                    style="background-color: <?= htmlspecialcharsbx($card['COLOR']) ?>;color: <?= htmlspecialcharsbx($card['TEXT_COLOR']) ?>"><?= htmlspecialcharsbx($card['MARK']) ?></span>
                                            <?php } ?>
                                            <div>
                                                <?php if ($card['NAME'] !== '') { ?>
                                                    <p class="belveb-team__name"><?= htmlspecialcharsbx($card['NAME']) ?></p>
                                                <?php } ?>
                                                <?php if ($card['POSITION'] !== '') { ?>
                                                    <p class="belveb-team__role"><?= htmlspecialcharsbx($card['POSITION']) ?></p>
                                                <?php } ?>
                                                <?php if ($card['PLACE'] !== '') { ?>
                                                    <p class="belveb-team__place"><?= htmlspecialcharsbx($card['PLACE']) ?></p>
                                                <?php } ?>
                                            </div>
                                        </div>
                                    <?php } ?>
                                </div>
                            <?php } ?>
                            <?php if ($card['TEXT'] !== '') { ?>
                                <p class="belveb-team__text"><?= htmlspecialcharsbx($card['TEXT']) ?></p>
                            <?php } ?>
                        </div>
                    </div>
                    <?php if ($card['IMAGE'] !== '') { ?>
                        <img class="belveb-team__logo" src="<?= htmlspecialcharsbx($card['IMAGE']) ?>" alt="" width="342"
                            height="242">
                    <?php } ?>
                </article>
            <?php } ?>
        </div>
    <?php } ?>
</section>