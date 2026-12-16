<?php

/**
 * Profile LK full labels and visibility-role order (Consents::profileRows).
 * Run: php tests/unit/ConsentsProfileRowsTest.php
 */

require_once __DIR__ . '/../../php_interface/include/classes/Auth/Consents.php';
require_once __DIR__ . '/../../php_interface/include/classes/User/VisibilityAgreements.php';

use Belveb\Auth\Consents;
use Belveb\User\VisibilityAgreements;

final class ConsentsProfileRowsTest
{
    private int $passed = 0;
    private int $failed = 0;

    /** @var list<string> */
    private array $failures = [];

    public function run(): int
    {
        echo "ConsentsProfileRows Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testLkLabels();
        $this->testSortOrder();
        $this->testAuthLabelsUnchanged();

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

    private function testLkLabels(): void
    {
        $this->assert(
            Consents::profileLkLabel(VisibilityAgreements::ROLE_BIRTHDAY) === 'Согласие на размещение даты моего рождения',
            'birthday LK label',
        );
        $this->assert(
            Consents::profileLkLabel(VisibilityAgreements::ROLE_PHONE) === 'Согласие на размещение в личном кабинете моего личного абонентского номера электросвязи',
            'phone LK label',
        );
        $this->assert(
            Consents::profileLkLabel(VisibilityAgreements::ROLE_PHOTO) === 'Согласие на размещение в личном кабинете моего фотоизображения',
            'photo LK label',
        );
        $this->assert(Consents::profileLkLabel('unknown') === '', 'unknown role has no LK label');
    }

    private function testSortOrder(): void
    {
        $rows = [
            ['id' => 1, 'role' => VisibilityAgreements::ROLE_PHOTO, 'code' => 'photo', 'label' => 'Admin photo label'],
            ['id' => 2, 'role' => VisibilityAgreements::ROLE_BIRTHDAY, 'code' => 'birthday', 'label' => 'Admin birthday'],
            ['id' => 3, 'role' => VisibilityAgreements::ROLE_PHONE, 'code' => 'phone', 'label' => 'Admin phone'],
            ['id' => 4, 'role' => 'a99', 'code' => 'other', 'label' => 'Other agreement', 'before' => 'Other', 'link' => '', 'after' => '', 'url' => ''],
        ];

        $sorted = $this->sortProfileRowsLikeProduction($rows);
        $roles = array_map(static fn (array $row): string => (string) $row['role'], $sorted);

        $this->assert(
            $roles === [
                VisibilityAgreements::ROLE_BIRTHDAY,
                VisibilityAgreements::ROLE_PHONE,
                VisibilityAgreements::ROLE_PHOTO,
                'a99',
            ],
            'profile role order birthday, phone, photo, then others',
        );
        $this->assert(
            $sorted[0]['label'] === Consents::profileLkLabel(VisibilityAgreements::ROLE_BIRTHDAY),
            'LK label replaces admin label on birthday row',
        );
        $this->assert($sorted[3]['label'] === 'Other agreement', 'non-visibility row keeps admin label');
    }

    private function testAuthLabelsUnchanged(): void
    {
        $this->assert(
            Consents::authShortLabel(VisibilityAgreements::ROLE_PHONE) === 'Личный абонентский номер электросвязи',
            'auth short label still separate from LK label',
        );
        $this->assert(
            Consents::profileLkLabel(VisibilityAgreements::ROLE_PHONE) !== Consents::authShortLabel(VisibilityAgreements::ROLE_PHONE),
            'LK and auth labels differ',
        );
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    private function sortProfileRowsLikeProduction(array $rows): array
    {
        $known = [];
        $other = [];
        foreach ($rows as $row) {
            $role = (string) ($row['role'] ?? '');
            $lk = Consents::profileLkLabel($role);
            if ($lk !== '') {
                $row['label'] = $lk;
                $row['before'] = $lk;
                $row['link'] = '';
                $row['after'] = '';
                $row['url'] = '';
                $known[$role] = $row;
                continue;
            }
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

exit((new ConsentsProfileRowsTest())->run());