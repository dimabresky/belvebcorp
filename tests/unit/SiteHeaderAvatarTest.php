<?php

/**
 * Site header avatar must respect photo visibility consent like other Avatar surfaces.
 * Run: php tests/unit/SiteHeaderAvatarTest.php
 */

declare(strict_types=1);

final class SiteHeaderAvatarTest
{
    private int $passed = 0;

    private int $failed = 0;

    /** @var list<string> */
    private array $failures = [];

    public function run(): int
    {
        echo "SiteHeaderAvatar Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testHeaderWiring();
        $this->testBelvebAvatarMarker();
        $this->testProfileHeaderSync();
        $this->testNewsAuthorPhotos();

        echo "\n" . str_repeat('=', 50) . "\n";
        echo "Results: {$this->passed} passed, {$this->failed} failed\n";

        if ($this->failed > 0) {
            echo "\nFailures:\n";
            foreach ($this->failures as $failure) {
                echo "  - {$failure}\n";
            }
        }

        return $this->failed > 0 ? 1 : 0;
    }

    private function assert(bool $condition, string $message): void
    {
        if ($condition) {
            $this->passed++;
            echo '.';
        } else {
            $this->failed++;
            $this->failures[] = $message;
            echo 'F';
        }
    }

    private function testHeaderWiring(): void
    {
        $header = (string) file_get_contents(__DIR__ . '/../../templates/belvebcorp/header.php');
        $this->assert(str_contains($header, 'ColleagueVisibility::viewer'), 'header builds colleague visibility for viewer');
        $this->assert(
            preg_match('/Avatar::view\(\$headerRow,\s*40,\s*\$headerVisibility\)/', $header) === 1,
            'header passes visibility into Avatar::view'
        );
        $this->assert(
            str_contains($header, "addJs(SITE_TEMPLATE_PATH . '/js/site-header-avatar.js')"),
            'header loads site header avatar sync script'
        );
    }

    private function testBelvebAvatarMarker(): void
    {
        $functions = (string) file_get_contents(__DIR__ . '/../../php_interface/include/functions.php');
        $this->assert(
            str_contains($functions, 'data-avatar-photo'),
            'belvebAvatar exposes data-avatar-photo for tests and sync'
        );
    }

    private function testProfileHeaderSync(): void
    {
        $card = (string) file_get_contents(__DIR__ . '/../../components/belveb/profile.header/templates/.default/ui/card.php');
        $script = (string) file_get_contents(__DIR__ . '/../../templates/belvebcorp/js/site-header-avatar.js');
        $this->assert(str_contains($card, 'syncSiteHeaderAvatar'), 'profile syncs site header after consent changes');
        $this->assert(
            str_contains($card, 'headerAvatarViewForSync'),
            'profile builds server URL view for header sync'
        );
        $this->assert(
            str_contains($card, 'window.BelvebSiteHeaderAvatar'),
            'profile falls back when BX namespace is missing'
        );
        $this->assert(
            str_contains($card, 'if (!this.payload.canEdit)'),
            'profile sync skips colleague profile'
        );
        $this->assert(
            str_contains($card, 'viewerId !== subjectId'),
            'profile sync checks USER_ID against SUBJECT_USER_ID'
        );
        $this->assert(
            preg_match('/self\.leave\(\);[\s\S]*?self\.syncSiteHeaderAvatar\(\);/m', $card) === 1,
            'profile save syncs header after leave() revokes blob preview'
        );
        $this->assert(str_contains($script, 'avatarHex'), 'site header avatar validates palette hex');
        $this->assert(str_contains($script, 'belveb-avatar__mark'), 'site header avatar restores default user icon');
        $this->assert(str_ends_with($script, "\n"), 'site-header-avatar.js ends with newline');
    }

    private function testNewsAuthorPhotos(): void
    {
        $paths = [
            __DIR__ . '/../../components/belveb/news.home/class.php',
            __DIR__ . '/../../php_interface/include/classes/News/Reactions.php',
            __DIR__ . '/../../templates/belvebcorp/components/bitrix/news.list/news/result_modifier.php',
            __DIR__ . '/../../templates/belvebcorp/components/bitrix/news.detail/news/result_modifier.php',
        ];
        foreach ($paths as $path) {
            $source = (string) file_get_contents($path);
            $this->assert(
                str_contains($source, 'Avatar::view') || str_contains($source, 'Avatar::viewMany'),
                basename($path) . ' gates author photos via Avatar'
            );
            $this->assert(
                str_contains($source, 'ColleagueVisibility::viewer'),
                basename($path) . ' uses ColleagueVisibility for authors'
            );
            $this->assert(
                !str_contains($source, "'PERSONAL_PHOTO'"),
                basename($path) . ' does not read PERSONAL_PHOTO directly'
            );
        }
    }
}

exit((new SiteHeaderAvatarTest())->run());