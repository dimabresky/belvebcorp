<?php

/**
 * Welcome board cache must not store viewer-specific phone/avatar fields.
 * Run: php tests/unit/WelcomeBoardCacheTest.php
 */

final class WelcomeBoardCacheTest
{
    private int $passed = 0;
    private int $failed = 0;

    /** @var list<string> */
    private array $failures = [];

    public function run(): int
    {
        echo "Welcome board cache Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testCacheStoresBundlesNotCards();
        $this->testViewerPresentationAfterCache();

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

    private function testCacheStoresBundlesNotCards(): void
    {
        $source = (string) file_get_contents(
            __DIR__ . '/../../php_interface/include/classes/Welcome/Board.php'
        );
        $this->assert(str_contains($source, 'collectBundles'), 'board collects cacheable bundles');
        $cardsStart = strpos($source, 'private static function cards');
        $cardsEnd = strpos($source, 'private static function departmentCard', $cardsStart ?: 0);
        $cardsBody = ($cardsStart !== false && $cardsEnd !== false)
            ? substr($source, $cardsStart, $cardsEnd - $cardsStart)
            : '';
        $this->assert($cardsBody !== '' && !str_contains($cardsBody, 'Person::card('), 'cards() does not call Person::card');
        $this->assert(str_contains($source, "'user' => \$row"), 'bundle stores raw user row');
    }

    private function testViewerPresentationAfterCache(): void
    {
        $source = (string) file_get_contents(
            __DIR__ . '/../../php_interface/include/classes/Welcome/Board.php'
        );
        $this->assert(str_contains($source, 'presentPeople'), 'forClient builds cards after cache');
        $this->assert(
            str_contains($source, 'Person::card(') && str_contains($source, 'query[\'viewerId\']'),
            'Person::card receives viewer id after cache read'
        );
    }
}

exit((new WelcomeBoardCacheTest())->run());