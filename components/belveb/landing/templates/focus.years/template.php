<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$data = is_array($arResult['DATA'] ?? null) ? $arResult['DATA'] : [];
$title = \Belveb\Landing\Values::text($data['title'] ?? '', 160);
$text = \Belveb\Landing\Values::text($data['text'] ?? '', 2000);
$doneLabel = (string) GetMessage('BELVEB_LANDING_FOCUS_DONE');
$nowLabel = (string) GetMessage('BELVEB_LANDING_FOCUS_NOW');
$years = [];
foreach (\Belveb\Landing\Values::rows($data['items'] ?? [], 8) as $row) {
    $name = \Belveb\Landing\Values::text($row['name'] ?? '', 40);
    $heading = \Belveb\Landing\Values::text($row['heading'] ?? '', 120);
    $caption = \Belveb\Landing\Values::text($row['caption'] ?? '', 80);
    $emoji = \Belveb\Landing\Values::text($row['emoji'] ?? '', 16);
    $topic = \Belveb\Landing\Values::text($row['topic'] ?? '', 120);
    $body = \Belveb\Landing\Values::html($row['body'] ?? '');
    $done = in_array($row['done'] ?? false, [true, 1, '1', 'Y'], true);
    $extra = [];
    foreach (\Belveb\Landing\Values::rows($row['extra'] ?? [], 8) as $side) {
        $sideEmoji = \Belveb\Landing\Values::text($side['emoji'] ?? '', 16);
        $sideName = \Belveb\Landing\Values::text($side['name'] ?? '', 120);
        $sideText = \Belveb\Landing\Values::html($side['text'] ?? '');
        if ($sideEmoji === '' && $sideName === '' && $sideText === '') {
            continue;
        }
        $extra[] = [
            'EMOJI' => $sideEmoji,
            'NAME' => $sideName,
            'TEXT' => $sideText,
        ];
    }
    if ($name === '' && $heading === '' && $topic === '' && $body === '' && $extra === []) {
        continue;
    }
    $years[] = [
        'NAME' => $name,
        'DONE' => $done,
        'HEADING' => $heading,
        'CAPTION' => $caption,
        'EMOJI' => $emoji,
        'TOPIC' => $topic,
        'BODY' => $body,
        'EXTRA' => $extra,
        'STATUS' => $done ? $doneLabel : $nowLabel,
    ];
}
if ($title === '' && $text === '' && $years === []) {
    return;
}
$active = 0;
foreach ($years as $index => $year) {
    if (!$year['DONE']) {
        $active = $index;
        break;
    }
}
?>
<section class="belveb-focus" data-belveb-focus>
    <?php if ($title !== '') { ?>
        <h2><?= htmlspecialcharsbx($title) ?></h2>
    <?php } ?>
    <?php if ($text !== '') { ?>
        <p class="belveb-focus__lead"><?= nl2br(htmlspecialcharsbx($text)) ?></p>
    <?php } ?>
    <?php if ($years !== []) { ?>
        <div class="belveb-focus__years" role="tablist">
            <?php foreach ($years as $index => $year) { ?>
                <button class="belveb-focus__year<?= $index === $active ? ' is-active' : '' ?><?= $year['DONE'] ? '' : ' is-current' ?>" type="button" role="tab" data-belveb-focus-year aria-pressed="<?= $index === $active ? 'true' : 'false' ?>">
                    <?php if ($year['NAME'] !== '') { ?>
                        <strong><?= htmlspecialcharsbx($year['NAME']) ?></strong>
                    <?php } ?>
                    <span><?= htmlspecialcharsbx($year['STATUS']) ?></span>
                </button>
            <?php } ?>
        </div>
        <?php foreach ($years as $index => $year) { ?>
            <div class="belveb-focus__panel<?= $index === $active ? '' : ' is-hidden' ?>" role="tabpanel" data-belveb-focus-panel>
                <div class="belveb-focus__head">
                    <?php if ($year['HEADING'] !== '') { ?>
                        <h3><?= htmlspecialcharsbx($year['HEADING']) ?></h3>
                    <?php } ?>
                    <span class="belveb-focus__badge<?= $year['DONE'] ? '' : ' is-current' ?>"><?= htmlspecialcharsbx($year['STATUS']) ?></span>
                </div>
                <?php if ($year['CAPTION'] !== '' || $year['EMOJI'] !== '' || $year['TOPIC'] !== '' || $year['BODY'] !== '') { ?>
                    <div class="belveb-focus__main">
                        <?php if ($year['CAPTION'] !== '') { ?>
                            <p class="belveb-focus__caption"><?= htmlspecialcharsbx($year['CAPTION']) ?></p>
                        <?php } ?>
                        <?php if ($year['EMOJI'] !== '') { ?>
                            <p class="belveb-focus__emoji" aria-hidden="true"><?= htmlspecialcharsbx($year['EMOJI']) ?></p>
                        <?php } ?>
                        <?php if ($year['TOPIC'] !== '') { ?>
                            <p class="belveb-focus__topic"><?= htmlspecialcharsbx($year['TOPIC']) ?></p>
                        <?php } ?>
                        <?php if ($year['BODY'] !== '') { ?>
                            <div class="belveb-focus__text"><?= $year['BODY'] ?></div>
                        <?php } ?>
                    </div>
                <?php } ?>
                <?php if ($year['EXTRA'] !== []) { ?>
                    <div class="belveb-focus__side">
                        <?php foreach ($year['EXTRA'] as $side) { ?>
                            <div class="belveb-focus__card">
                                <?php if ($side['EMOJI'] !== '') { ?>
                                    <p class="belveb-focus__emoji" aria-hidden="true"><?= htmlspecialcharsbx($side['EMOJI']) ?></p>
                                <?php } ?>
                                <?php if ($side['NAME'] !== '') { ?>
                                    <p class="belveb-focus__name"><?= htmlspecialcharsbx($side['NAME']) ?></p>
                                <?php } ?>
                                <?php if ($side['TEXT'] !== '') { ?>
                                    <div class="belveb-focus__note"><?= $side['TEXT'] ?></div>
                                <?php } ?>
                            </div>
                        <?php } ?>
                    </div>
                <?php } ?>
            </div>
        <?php } ?>
    <?php } ?>
</section>
