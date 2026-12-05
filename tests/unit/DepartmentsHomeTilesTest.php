<?php

/**
 * Unit tests for belveb:departments.home tile list helpers.
 * Run: php tests/unit/DepartmentsHomeTilesTest.php
 */

namespace Bitrix\Main\Localization {
    if (!class_exists(Loc::class, false)) {
        class Loc
        {
            public static function loadMessages(string $file): void
            {
            }

            public static function getMessage(string $code): ?string
            {
                return '#N# работников';
            }
        }
    }
}

namespace Bitrix\Main {
    if (!class_exists(Error::class, false)) {
        class Error
        {
            public function __construct(private string $message, private string $code)
            {
            }
        }
    }
    if (!class_exists(ErrorCollection::class, false)) {
        class ErrorCollection
        {
            /** @var list<Error> */
            private array $errors = [];

            public function setError(Error $error): void
            {
                $this->errors[] = $error;
            }

            /**
             * @return list<Error>
             */
            public function toArray(): array
            {
                return $this->errors;
            }

            public function getErrorByCode($code): ?Error
            {
                return null;
            }
        }
    }
}

namespace Bitrix\Main\Engine\Contract {
    if (!interface_exists(Controllerable::class, false)) {
        interface Controllerable
        {
        }
    }
    if (!interface_exists(Errorable::class, false)) {
        interface Errorable
        {
        }
    }
}

namespace {
    define('B_PROLOG_INCLUDED', true);

    if (!class_exists('CBitrixComponent', false)) {
        class CBitrixComponent
        {
            public function __construct($component = null)
            {
            }
        }
    }

    require_once __DIR__ . '/../../components/belveb/departments.home/class.php';

    final class DepartmentsHomeTilesTest
    {
        private int $passed = 0;
        private int $failed = 0;

        /** @var list<string> */
        private array $failures = [];

        public function run(): int
        {
            echo "DepartmentsHomeTiles Unit Tests\n";
            echo str_repeat('=', 50) . "\n\n";

            $this->testNormalizeQuery();
            $this->testTilesLimitWithoutQuery();
            $this->testTilesNoLimitWithQuery();
            $this->testTilesSkipUnsafeUrl();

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

        /**
         * @param list<array<string, mixed>> $cards
         */
        private function sampleCards(int $count): array
        {
            $rows = [];
            for ($i = 1; $i <= $count; $i++) {
                $rows[] = [
                    'id' => $i,
                    'name' => 'Dept ' . $i,
                    'url' => '/departments/s/dept-' . $i . '/',
                    'employeeCount' => 3,
                ];
            }

            return $rows;
        }

        private function testNormalizeQuery(): void
        {
            $this->assert(DepartmentsHomeComponent::normalizeQuery('  ab ') === 'ab', 'trim query');
            $this->assert(DepartmentsHomeComponent::normalizeQuery(12) === '12', 'scalar query');
            $this->assert(DepartmentsHomeComponent::normalizeQuery(['x']) === '', 'non-scalar query');
            $long = str_repeat('а', 120);
            $this->assert(mb_strlen(DepartmentsHomeComponent::normalizeQuery($long)) === 100, 'max length');
        }

        private function testTilesLimitWithoutQuery(): void
        {
            $items = DepartmentsHomeComponent::tilesForQuery($this->sampleCards(12), '');
            $this->assert(count($items) === 8, 'default tile limit');
            $this->assert($items[0]['id'] === 1 && $items[7]['id'] === 8, 'first eight departments');
        }

        private function testTilesNoLimitWithQuery(): void
        {
            $items = DepartmentsHomeComponent::tilesForQuery($this->sampleCards(12), 'dept');
            $this->assert(count($items) === 12, 'search returns all matches');
        }

        private function testTilesSkipUnsafeUrl(): void
        {
            $cards = [
                ['id' => 1, 'name' => 'Ok', 'url' => '/departments/s/ok/', 'employeeCount' => 1],
                ['id' => 2, 'name' => 'Bad', 'url' => 'https://evil.test/', 'employeeCount' => 1],
            ];
            $items = DepartmentsHomeComponent::tilesForQuery($cards, 'x');
            $this->assert(count($items) === 1 && $items[0]['id'] === 1, 'unsafe url skipped');
        }
    }

    exit((new DepartmentsHomeTilesTest())->run());
}