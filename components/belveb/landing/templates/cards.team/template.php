<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$initials = static function (string $name): string {
    $parts = preg_split('/\s+/u', $name) ?: [];
    $letters = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $letters .= mb_strtoupper(mb_substr($part, 0, 1));
    }

    return $letters;
};

$avatarColor = static function (string $name): string {
    $hue = crc32(mb_strtolower($name)) % 360;
    $saturation = 0.58;
    $lightness = 0.46;
    $hsl = static function (float $h, float $s, float $l): array {
        $c = (1 - abs(2 * $l - 1)) * $s;
        $x = $c * (1 - abs(fmod($h / 60, 2) - 1));
        $m = $l - $c / 2;
        $h = fmod($h, 360);
        if ($h < 60) {
            [$r, $g, $b] = [$c, $x, 0.0];
        } elseif ($h < 120) {
            [$r, $g, $b] = [$x, $c, 0.0];
        } elseif ($h < 180) {
            [$r, $g, $b] = [0.0, $c, $x];
        } elseif ($h < 240) {
            [$r, $g, $b] = [0.0, $x, $c];
        } elseif ($h < 300) {
            [$r, $g, $b] = [$x, 0.0, $c];
        } else {
            [$r, $g, $b] = [$c, 0.0, $x];
        }

        return [$r + $m, $g + $m, $b + $m];
    };
    $luminance = static function (array $rgb): float {
        $channels = [];
        foreach ($rgb as $channel) {
            $channels[] = $channel <= 0.03928
                ? $channel / 12.92
                : (($channel + 0.055) / 1.055) ** 2.4;
        }

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    };
    $color = [0.16, 0.16, 0.16];
    for ($step = 0; $step < 14; $step++) {
        $color = $hsl((float) $hue, $saturation, $lightness);
        if (1.05 / ($luminance($color) + 0.05) >= 4.5) {
            break;
        }
        $lightness = max(0.16, $lightness - 0.03);
    }

    return sprintf(
        'rgb(%d, %d, %d)',
        (int) round($color[0] * 255),
        (int) round($color[1] * 255),
        (int) round($color[2] * 255)
    );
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
    $cards[] = [
        'TITLE' => $cardTitle,
        'CAPTION' => $caption,
        'NAME' => $name,
        'PHOTO' => $photo,
        'MARK' => $mark,
        'COLOR' => $mark !== '' ? $avatarColor($name) : '',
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
                                                    style="background-color: <?= htmlspecialcharsbx($card['COLOR']) ?>"><?= htmlspecialcharsbx($card['MARK']) ?></span>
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