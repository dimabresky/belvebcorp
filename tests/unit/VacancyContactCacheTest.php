<?php

/**
 * Vacancy contacts must be resolved per viewer, not baked into shared catalog/reader cache.
 * Run: php tests/unit/VacancyContactCacheTest.php
 */

final class VacancyContactCacheTest
{
    private int $passed = 0;
    private int $failed = 0;

    /** @var list<string> */
    private array $failures = [];

    public function run(): int
    {
        echo "Vacancy contact cache Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testCatalogReadDoesNotResolveContacts();
        $this->testReaderPrepareDoesNotStoreContact();
        $this->testReaderPageResolvesContacts();
        $this->testVacancyCardContactPassesPhones();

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

    private function testCatalogReadDoesNotResolveContacts(): void
    {
        $source = (string) file_get_contents(
            __DIR__ . '/../../php_interface/include/classes/Vacancies/VacancyCatalog.php'
        );
        $this->assert(
            !str_contains($source, 'Applicant::contactMany'),
            'catalog cache does not resolve viewer-specific contacts'
        );
    }

    private function testReaderPrepareDoesNotStoreContact(): void
    {
        $source = (string) file_get_contents(
            __DIR__ . '/../../php_interface/include/classes/Vacancies/VacancyReader.php'
        );
        $this->assert(
            str_contains($source, "'responsibleId'"),
            'reader index keeps responsibleId for deferred contact resolution'
        );
        $this->assert(
            !preg_match("/'contact'\\s*=>\\s*VacancyCard::contact/", $source),
            'reader prepare does not bake contact into cache'
        );
        $this->assert(
            str_contains($source, 'Applicant::contactMany'),
            'reader page resolves contacts per request'
        );
    }

    private function testReaderPageResolvesContacts(): void
    {
        $source = (string) file_get_contents(
            __DIR__ . '/../../php_interface/include/classes/Vacancies/VacancyReader.php'
        );
        $this->assert(
            str_contains($source, "row['contact'] = \$contacts"),
            'page maps contacts onto slice rows before public card'
        );
    }

    private function testVacancyCardContactPassesPhones(): void
    {
        $source = (string) file_get_contents(
            __DIR__ . '/../../php_interface/include/classes/Vacancies/VacancyCard.php'
        );
        $this->assert(str_contains($source, "'phones' => \$phones"), 'VacancyCard::contact exposes phones array');
    }
}

exit((new VacancyContactCacheTest())->run());