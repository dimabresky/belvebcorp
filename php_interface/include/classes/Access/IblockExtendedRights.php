<?php

namespace Belveb\Access;

use Belveb\JobInstructionsIblockInstaller;

/**
 * Ensures optional iblocks from the access matrix exist before iblock_rights are applied.
 * Dept_manager uses plain iblock-level grants (no per-element extended rights).
 */
final class IblockExtendedRights
{
    /** @var list<string> */
    private const INSTALLER_KEYS = ['job_instructions'];

    /**
     * @param array<string, mixed> $matrix
     * @param array<string, int> $stringIdToId
     */
    public static function applyFromMatrix(array $matrix, bool $apply, array $stringIdToId = []): array
    {
        unset($stringIdToId);

        $changed = 0;
        $messages = [];
        $iblocks = $matrix['iblocks'] ?? [];

        foreach (self::INSTALLER_KEYS as $key) {
            if ($key === 'job_instructions' && class_exists(JobInstructionsIblockInstaller::class)) {
                if (!$apply) {
                    $messages[] = 'job_instructions: install (dry-run)';
                    continue;
                }
                try {
                    $result = (new JobInstructionsIblockInstaller())->install();
                    $messages[] = 'job_instructions: ensure iblock id=' . (int) ($result['id'] ?? 0)
                        . ($result['created'] ?? false ? ' (created)' : ' (exists)');
                    if (($result['id'] ?? 0) > 0) {
                        $changed++;
                    }
                } catch (\Throwable $exception) {
                    $messages[] = 'job_instructions: install failed: ' . $exception->getMessage();
                }
            }
        }

        foreach ($iblocks as $key => $meta) {
            if (!is_string($key) || str_starts_with($key, '_') || !is_array($meta)) {
                continue;
            }
            $rule = $matrix['iblock_rights'][$key] ?? null;
            if (!is_array($rule) || !isset($rule['_extended'])) {
                continue;
            }
            $messages[] = "{$key}: _extended ignored (plain iblock_rights for dept_manager)";
        }

        return ['changed' => $changed, 'messages' => $messages];
    }
}