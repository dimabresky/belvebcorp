<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$data = is_array($arResult['DATA'] ?? null) ? $arResult['DATA'] : [];
$badgeColors = [
    'pdf' => '#EB4254',
    'doc' => '#3873FF',
    'docx' => '#3873FF',
    'ppt' => '#FF7438',
    'pptx' => '#FF7438',
];
$icon = $this->GetFolder() . '/images/file-line.svg';
$files = [];
foreach (\Belveb\Landing\Values::rows($data['files'] ?? [], 20) as $row) {
    $path = \Belveb\Landing\Values::file($row['file'] ?? '');
    $name = \Belveb\Landing\Values::text($row['name'] ?? '', 200);
    if ($path === '' && $name === '') {
        continue;
    }
    $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    $label = strtoupper(substr($extension, 0, 4));
    $files[] = [
        'PATH' => $path,
        'NAME' => $name !== '' ? $name : $label,
        'SIZE' => \Belveb\Landing\Values::fileSize($path),
        'LABEL' => $label,
        'COLOR' => $badgeColors[$extension] ?? '#9799B1',
    ];
}
$title = \Belveb\Landing\Values::text($data['title'] ?? '', 120);
if ($files === []) {
    return;
}
?>
<section class="belveb-files mt-10">
    <?php if ($title !== '') { ?>
        <h2 class="belveb-files__title"><?= htmlspecialcharsbx($title) ?></h2>
    <?php } ?>
    <div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-2">
    <?php foreach ($files as $file) { ?>
        <?php $tag = $file['PATH'] !== '' && $file['SIZE'] !== '' ? 'a' : 'div'; ?>
        <<?= $tag ?> class="belveb-files__item flex min-w-0 items-center gap-[13px] rounded-[15px] border border-[#c3c2d3] py-3 pr-11 pl-[11px]<?= $tag === 'a' ? ' cursor-pointer' : '' ?>"<?= $tag === 'a' ? ' href="' . htmlspecialcharsbx($file['PATH']) . '" target="_blank" rel="noopener noreferrer"' : '' ?>>
            <span class="flex size-20 shrink-0 items-center justify-center rounded-[10px] bg-[#e9ecff]">
                <span class="relative">
                    <img src="<?= htmlspecialcharsbx($icon) ?>" width="44.5714" height="60" alt="">
                    <?php if ($file['LABEL'] !== '') { ?>
                        <span class="absolute top-7 left-0 rounded px-[5px] py-1 text-[10px] font-bold tracking-[-0.2px] text-white uppercase" style="background-color: <?= htmlspecialcharsbx($file['COLOR']) ?>"><?= htmlspecialcharsbx($file['LABEL']) ?></span>
                    <?php } ?>
                </span>
            </span>
            <span class="min-w-0 max-w-[338px]">
                <span class="belveb-files__name block break-words text-[20px] font-medium leading-[22px] text-[#252525]" title="<?= htmlspecialcharsbx($file['NAME']) ?>"><?= htmlspecialcharsbx($file['NAME']) ?></span>
                <?php if ($file['SIZE'] !== '') { ?>
                    <span class="mt-[3px] block text-[15px] leading-[22px] text-[#9799b1]"><?= htmlspecialcharsbx($file['SIZE']) ?></span>
                <?php } ?>
            </span>
        </<?= $tag ?>>
    <?php } ?>
    </div>
</section>
