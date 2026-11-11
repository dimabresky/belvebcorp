<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

if (!function_exists('belvebLandingYoutubeId')) {
    function belvebLandingYoutubeId(string $url): string
    {
        $parts = parse_url($url);
        if (!is_array($parts)) {
            return '';
        }
        $host = strtolower((string) ($parts['host'] ?? ''));
        $host = (string) preg_replace('/^www\./', '', $host);
        if (!in_array($host, ['youtube.com', 'm.youtube.com', 'youtu.be', 'youtube-nocookie.com'], true)) {
            return '';
        }
        $id = '';
        if ($host === 'youtu.be') {
            $id = explode('/', trim((string) ($parts['path'] ?? ''), '/'))[0] ?? '';
        } else {
            $query = [];
            parse_str((string) ($parts['query'] ?? ''), $query);
            if (isset($query['v']) && is_string($query['v'])) {
                $id = $query['v'];
            } elseif (preg_match('#^/(?:embed|shorts)/([A-Za-z0-9_-]{11})#', (string) ($parts['path'] ?? ''), $match) === 1) {
                $id = $match[1];
            }
        }

        return preg_match('/^[A-Za-z0-9_-]{11}$/', $id) === 1 ? $id : '';
    }
}

$data = is_array($arResult['DATA'] ?? null) ? $arResult['DATA'] : [];
$title = \Belveb\Landing\Values::text($data['title'] ?? '', 120);
$types = [
    'mp4' => 'video/mp4',
    'webm' => 'video/webm',
    'ogg' => 'video/ogg',
];
$videos = [];
foreach (\Belveb\Landing\Values::rows($data['videos'] ?? [], 12) as $row) {
    $name = \Belveb\Landing\Values::text($row['name'] ?? '', 200);
    $poster = \Belveb\Landing\Values::file($row['poster'] ?? '');
    $file = \Belveb\Landing\Values::file($row['file'] ?? '');
    $url = \Belveb\Landing\Values::link($row['url'] ?? '');
    // Файл показывается как есть. Ссылка YouTube берётся только без файла, плеер открывается на домене без куков.
    $youtube = $file === '' ? belvebLandingYoutubeId($url) : '';
    if ($name === '' && $poster === '' && $file === '' && $youtube === '') {
        continue;
    }
    $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    $videos[] = [
        'NAME' => $name,
        'POSTER' => $poster,
        'FILE' => $file,
        'TYPE' => $types[$extension] ?? '',
        'YOUTUBE' => $youtube,
    ];
}
if ($videos === []) {
    return;
}
?>
<section class="belveb-video">
    <?php if ($title !== '') { ?>
        <h2 class="belveb-video__title"><?= htmlspecialcharsbx($title) ?></h2>
    <?php } ?>
    <div class="belveb-video__grid">
        <?php foreach ($videos as $video) { ?>
            <?php
            $bareYoutube = $video['YOUTUBE'] !== '' && $video['FILE'] === '' && $video['POSTER'] === '' && $video['NAME'] === '';
            ?>
            <article
                class="belveb-video__card"
                data-belveb-video
                <?php if ($video['YOUTUBE'] !== '') { ?>data-youtube-id="<?= htmlspecialcharsbx($video['YOUTUBE']) ?>"<?php } ?>
                data-title="<?= htmlspecialcharsbx($video['NAME']) ?>"
            >
                <div class="belveb-video__frame<?= $bareYoutube ? ' belveb-video__frame--ratio' : '' ?>" data-belveb-video-frame>
                    <?php if ($video['FILE'] !== '') { ?>
                        <video controls playsinline preload="metadata"<?php if ($video['POSTER'] !== '') { ?> poster="<?= htmlspecialcharsbx($video['POSTER']) ?>"<?php } ?>>
                            <source src="<?= htmlspecialcharsbx($video['FILE']) ?>"<?php if ($video['TYPE'] !== '') { ?> type="<?= htmlspecialcharsbx($video['TYPE']) ?>"<?php } ?>>
                        </video>
                    <?php } elseif ($video['POSTER'] !== '') { ?>
                        <img src="<?= htmlspecialcharsbx($video['POSTER']) ?>" alt="<?= htmlspecialcharsbx($video['NAME']) ?>">
                    <?php } elseif ($video['NAME'] !== '') { ?>
                        <p class="belveb-video__name"><?= htmlspecialcharsbx($video['NAME']) ?></p>
                    <?php } ?>
                    <?php if ($video['YOUTUBE'] !== '') { ?>
                        <button type="button" class="belveb-video__hit" data-belveb-video-open aria-label="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_LANDING_VIDEO_PLAY')) ?>"></button>
                        <button type="button" class="belveb-video__watch" data-belveb-video-open>
                            <span><?= GetMessage('BELVEB_LANDING_VIDEO_WATCH') ?></span>
                            <svg width="18" height="18" viewBox="0 0 18 18" aria-hidden="true"><rect x="1" y="3" width="16" height="12" rx="3" fill="#ff0033"/><path d="M8 7.2v3.6l3.2-1.8L8 7.2Z" fill="#fff"/></svg>
                        </button>
                    <?php } ?>
                </div>
            </article>
        <?php } ?>
    </div>
</section>
