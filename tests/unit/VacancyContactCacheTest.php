<?php

/**
 * Vacancy contacts must be resolved per viewer, not baked into shared catalog/reader cache.
 * Run: php tests/unit/VacancyContactCacheTest.php
 */

require_once __DIR__ . '/../../php_interface/include/classes/User/MobPhones.php';
require_once __DIR__ . '/../../php_interface/include/classes/User/ProfileMobPhones.php';
require_once __DIR__ . '/../../php_interface/include/classes/User/MobPhonesDisplay.php';
require_once __DIR__ . '/../../php_interface/include/classes/Vacancies/VacancyCard.php';

use Belveb\Vacancies\VacancyCard;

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
        $contact = VacancyCard::contact([
            'name' => 'Test',
            'phone' => '+375 (29) 111-11-11',
            'phones' => [
                ['text' => '+375 (29) 111-11-11', 'href' => 'tel:+375291111111'],
                ['text' => '+375 (33) 222-22-22', 'href' => 'tel:+375332222222'],
            ],
            'email' => 'a@b.c',
            'position' => 'HR',
            'department' => 'Dept',
            'avatar' => null,
        ]);
        $this->assert(is_array($contact), 'contact returns array');
        $this->assert(count($contact['phones'] ?? []) === 2, 'contact keeps phones list for template');
    }
}

exit((new VacancyContactCacheTest())->run());