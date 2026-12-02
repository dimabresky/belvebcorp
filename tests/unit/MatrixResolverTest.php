<?php

/**
 * Run: php tests/unit/MatrixResolverTest.php
 */

require_once __DIR__ . '/../../php_interface/include/classes/Access/MatrixResolver.php';
require_once __DIR__ . '/../../php_interface/include/classes/Access/IblockAdminGuard.php';

use Belveb\Access\IblockAdminGuard;
use Belveb\Access\MatrixResolver;

final class MatrixResolverTest
{
    private int $passed = 0;
    private int $failed = 0;
    /** @var list<string> */
    private array $failures = [];

    public function run(): int
    {
        echo "MatrixResolver Unit Tests\n";
        echo str_repeat('=', 50) . "\n\n";

        $this->testMixedGroupIdsResolved();
        $this->testMixedIblockIdsResolved();
        $this->testIblockReverseMapMatchesCanonicalResolver();
        $this->testPlaceholderAndEmptyCodeUseSnapshotId();
        $this->testSnapshotMissingReturnsNull();
        $this->testGrantUsesResolvedRole();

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

    private function testMixedGroupIdsResolved(): void
    {
        $groups = [
            'EDITOR_CAREER' => [
                'string_id' => 'editor_career',
                'id' => 7,
            ],
            'CONTENT_MANAGER' => [
                'string_id' => 'content_manager',
                'id' => null,
            ],
        ];

        $map = MatrixResolver::buildStringIdToGroupId($groups, static fn (string $sid): ?int => $sid === 'content_manager' ? 28 : null);
        $this->assert($map['editor_career'] === 7, 'Numeric id from matrix kept');
        $this->assert($map['content_manager'] === 28, 'Null id resolved via lookup');
        $this->assert(count($map) === 2, 'Both groups in map when one had matrix id');
    }

    private function testMixedIblockIdsResolved(): void
    {
        $iblocks = [
            'career' => ['id' => 7, 'type' => 'belveb_career', 'code' => 'vacancies'],
            'news' => ['id' => 8, 'type' => 'belveb_news', 'code' => 'news'],
        ];

        $map = MatrixResolver::buildIblockIdToKey($iblocks);
        $this->assert($map[7] === 'career', 'Known iblock id mapped');
        $this->assert($map[8] === 'news', 'Resolved iblock id mapped');
    }

    private function testIblockReverseMapMatchesCanonicalResolver(): void
    {
        $staleId = 17;
        $canonicalId = 18;
        $meta = [
            'id' => $staleId,
            'type' => 'belveb_department',
            'code' => 'belveb_department',
        ];

        $canonicalLookup = static function (string $key, array $meta) use ($canonicalId): ?int {
            unset($meta);
            if ($key === 'departments') {
                return $canonicalId;
            }

            return null;
        };

        $resolved = MatrixResolver::resolveIblockIdForKey('departments', $meta, $canonicalLookup);
        $this->assert($resolved === $canonicalId, 'resolveIblockIdForKey prefers injected canonical id');

        if (!defined('BELVEB_DEPARTMENTS_IBLOCK_ID')) {
            define('BELVEB_DEPARTMENTS_IBLOCK_ID', $canonicalId);
        }

        $fromEnv = MatrixResolver::resolveIblockId('departments', $meta);
        $mapEnv = MatrixResolver::buildIblockIdToKey(['departments' => $meta]);
        $this->assert($fromEnv === $canonicalId, 'resolveIblockId uses env for departments');
        $this->assert($mapEnv[$fromEnv] === 'departments', 'reverse map id matches resolveIblockId');
        $this->assert(!isset($mapEnv[$staleId]), 'reverse map must not register stale matrix iblock id');
    }

    private function testPlaceholderAndEmptyCodeUseSnapshotId(): void
    {
        MatrixResolver::resetCache();

        $iblocks = [
            'associations' => [
                'id' => 6,
                'type' => 'belveb_resources',
                'code' => '(AssociationsIblockInstaller)',
            ],
            'committees' => [
                'id' => 14,
                'type' => 'belveb_about',
                'code' => '(CommitteesIblockInstaller)',
            ],
            'supervisory' => [
                'id' => 15,
                'type' => 'belveb_about',
                'code' => '(SupervisoryIblockInstaller)',
            ],
            'news' => [
                'id' => 8,
                'type' => 'belveb_news',
                'code' => '',
            ],
        ];

        foreach ($iblocks as $key => $meta) {
            $resolved = MatrixResolver::resolveIblockId($key, $meta);
            $expected = (int) $meta['id'];
            $this->assert($resolved === $expected, "snapshot id for {$key} when code is empty or placeholder");
        }

        $map = MatrixResolver::buildIblockIdToKey($iblocks);
        $this->assert($map[6] === 'associations', 'reverse map includes associations snapshot');
        $this->assert($map[14] === 'committees', 'reverse map includes committees snapshot');
        $this->assert($map[15] === 'supervisory', 'reverse map includes supervisory snapshot');
        $this->assert($map[8] === 'news', 'reverse map includes empty-code snapshot');
    }

    private function testSnapshotMissingReturnsNull(): void
    {
        MatrixResolver::resetCache();

        $meta = [
            'id' => null,
            'type' => 'belveb_resources',
            'code' => '(AssociationsIblockInstaller)',
        ];
        $this->assert(MatrixResolver::resolveIblockId('associations', $meta) === null, 'placeholder without snapshot is null');
        $map = MatrixResolver::buildIblockIdToKey(['associations' => $meta]);
        $this->assert($map === [], 'reverse map skips unresolved iblock rows');
    }

    private function testGrantUsesResolvedRole(): void
    {
        $rulesNews = ['content_manager' => 'W', 'G2' => 'R'];
        $rulesShop = ['shop_manager' => 'W', 'G2' => 'R'];

        $this->assert(
            IblockAdminGuard::hasExplicitGrantInRules($rulesNews, ['content_manager']),
            'content_manager grant on news rules'
        );
        $this->assert(
            !IblockAdminGuard::hasExplicitGrantInRules($rulesShop, ['content_manager']),
            'content_manager denied on shop iblock'
        );
    }
}

exit((new MatrixResolverTest())->run());