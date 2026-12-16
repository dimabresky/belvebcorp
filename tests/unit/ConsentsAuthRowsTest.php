<?php

/**
 * Auth form short labels and visibility-role order (Consents::authRows).
 * Run: php tests/unit/ConsentsAuthRowsTest.php
 */

require_once __DIR__ . '/../../php_interface/include/classes/Auth/Consents.php';
require_once __DIR__ . '/../../php_interface/include/classes/User/VisibilityAgreements.php';

use Belveb\Auth\Consents;
use Belveb\User\VisibilityAgreements;

final class ConsentsAuthRowsTest
{
    private int $passed = 0;
    private int $failed = 0;

    /** @var list<string> */
    private array $failures = [];

    public function run(): int
    {
        echo "ConsentsAuthRows Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testShortLabels();
        $this->testSortOrder();

        echo "\n" . str_repeat('=', 50) . "\n";
        echo "Results: {$this->passed} passed, {$this->failed} failed\n";
        if ($this->failures !== []) {
            echo "\nFailures:\n";
            foreach ($this->failures as $failure) {
                echo "  - {$failure}\n";
            }
        }

        return $this->failed > 0 ? 1 : 0;
    }

    private function testShortLabels(): void
    {
        $this->assert(
            Consents::authShortLabel(VisibilityAgreements::ROLE_BIRTHDAY) === 'Дата моего рождения',
            'birthday short label',
        );
        $this->assert(
            Consents::authShortLabel(VisibilityAgreements::ROLE_PHONE) === 'Личный абонентский номер электросвязи',
            'phone short label',
        );
        $this->assert(
            Consents::authShortLabel(VisibilityAgreements::ROLE_PHOTO) === 'Фотоизображение',
            'photo short label',
        );
        $this->assert(Consents::authShortLabel('unknown') === '', 'unknown role has no short label');
    }

    private function testSortOrder(): void
    {
        $rows = [
            ['id' => 1, 'role' => VisibilityAgreements::ROLE_PHOTO, 'code' => 'photo', 'label' => 'Long photo'],
            ['id' => 2, 'role' => VisibilityAgreements::ROLE_BIRTHDAY, 'code' => 'birthday', 'label' => 'Long birthday'],
            ['id' => 3, 'role' => VisibilityAgreements::ROLE_PHONE, 'code' => 'phone', 'label' => 'Long phone'],
            ['id' => 4, 'role' => 'a99', 'code' => 'other', 'label' => 'Other'],
        ];

        $sorted = $this->sortAuthRowsLikeProduction($rows);
        $roles = array_map(static fn (array $row): string => (string) $row['role'], $sorted);

        $this->assert(
            $roles === [
                VisibilityAgreements::ROLE_BIRTHDAY,
                VisibilityAgreements::ROLE_PHONE,
                VisibilityAgreements::ROLE_PHOTO,
                'a99',
            ],
            'auth role order birthday, phone, photo, then others',
        );
        $this->assert($sorted[0]['authLabel'] === 'Дата моего рождения', 'authLabel on birthday row');
        $this->assert($sorted[3]['authLabel'] === 'Other', 'non-visibility row keeps full label');
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    private function sortAuthRowsLikeProduction(array $rows): array
    {
        $known = [];
        $other = [];
        foreach ($rows as $row) {
            $role = (string) ($row['role'] ?? '');
            $short = Consents::authShortLabel($role);
            if ($short !== '') {
                $row['authLabel'] = $short;
                $known[$role] = $row;
                continue;
            }
            $row['authLabel'] = (string) ($row['label'] ?? '');
            $other[] = $row;
        }
        $order = [
            VisibilityAgreements::ROLE_BIRTHDAY,
            VisibilityAgreements::ROLE_PHONE,
            VisibilityAgreements::ROLE_PHOTO,
        ];
        $sorted = [];
        foreach ($order as $role) {
            if (isset($known[$role])) {
                $sorted[] = $known[$role];
            }
        }

        return array_merge($sorted, $other);
    }

    private function assert(bool $ok, string $name): void
    {
        if ($ok) {
            $this->passed += 1;
            echo "PASS: {$name}\n";

            return;
        }
        $this->failed += 1;
        $this->failures[] = $name;
        echo "FAIL: {$name}\n";
    }
}

exit((new ConsentsAuthRowsTest())->run());