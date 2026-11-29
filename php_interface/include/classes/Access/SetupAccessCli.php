<?php

namespace Belveb\Access;

/**
 * CLI argument parsing for tools/setup_access.php (no Bitrix).
 */
final class SetupAccessCli
{
    public const DEFAULT_DUMP_IDS_RELATIVE = 'tests/e2e/fixtures/access-ids.json';

    private const KNOWN_FLAGS = [
        '--apply',
        '--dry-run',
        '--only=…',
        '--dump-ids',
        '--dump-ids=…',
    ];

    /**
     * @param list<string> $argv
     *
     * @return array{
     *     apply: bool,
     *     only: list<string>,
     *     dumpIdsPath: ?string,
     *     error: ?string
     * }
     */
    public static function parseArgv(array $argv, string $repoRoot): array
    {
        $apply = in_array('--apply', $argv, true);
        $only = [];
        $dumpIdsPath = null;

        foreach ($argv as $index => $arg) {
            if ($index === 0) {
                continue;
            }

            if ($arg === '--apply' || $arg === '--dry-run') {
                continue;
            }

            if (str_starts_with($arg, '--only=')) {
                $only = array_values(array_filter(array_map('trim', explode(',', substr($arg, 7)))));

                continue;
            }

            if ($arg === '--dump-ids') {
                $dumpIdsPath = self::resolveDumpPath(self::DEFAULT_DUMP_IDS_RELATIVE, $repoRoot);

                continue;
            }

            if (str_starts_with($arg, '--dump-ids=')) {
                $dumpIdsPath = self::resolveDumpPath(substr($arg, 11), $repoRoot);

                continue;
            }

            if (str_starts_with($arg, '--')) {
                return [
                    'apply' => $apply,
                    'only' => $only,
                    'dumpIdsPath' => $dumpIdsPath,
                    'error' => self::unknownFlagMessage($arg),
                ];
            }
        }

        return [
            'apply' => $apply,
            'only' => $only,
            'dumpIdsPath' => $dumpIdsPath,
            'error' => null,
        ];
    }

    public static function resolveDumpPath(string $path, string $repoRoot): string
    {
        if ($path === '') {
            return rtrim($repoRoot, '/') . '/' . self::DEFAULT_DUMP_IDS_RELATIVE;
        }

        if (str_starts_with($path, '/')) {
            return $path;
        }

        return rtrim($repoRoot, '/') . '/' . ltrim($path, '/');
    }

    private static function unknownFlagMessage(string $arg): string
    {
        $known = implode(', ', self::KNOWN_FLAGS);

        return "Неизвестный аргумент: {$arg}\n"
            . "Подсказка: известные флаги — {$known}.";
    }
}