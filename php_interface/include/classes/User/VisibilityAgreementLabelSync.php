<?php

namespace Belveb\User;

use Bitrix\Main\UserConsent\Agreement;
use Bitrix\Main\UserConsent\Internals\AgreementTable;

/**
 * Idempotently sets LABEL_TEXT on visibility agreements mapped via BELVEB_VISIBILITY_AGREEMENT_*_ID.
 */
final class VisibilityAgreementLabelSync
{
    /**
     * @return array{updated: list<string>, skipped: list<string>, missing: list<string>}
     */
    public function sync(bool $dryRun = false): array
    {
        $updated = [];
        $skipped = [];
        $missing = [];

        foreach (VisibilityAgreementLabels::SYNC_ROLES as $role) {
            $agreementId = (int) (VisibilityAgreements::map()[$role] ?? 0);
            if ($agreementId < 1) {
                $missing[] = $role;
                continue;
            }

            $row = AgreementTable::getList([
                'filter' => [
                    '=ID' => $agreementId,
                    '=ACTIVE' => Agreement::ACTIVE,
                ],
                'select' => ['ID', 'CODE', 'LABEL_TEXT'],
                'limit' => 1,
            ])->fetch();
            if (!is_array($row)) {
                $missing[] = $role . ':id=' . $agreementId;
                continue;
            }

            $expected = VisibilityAgreementLabels::labelForRole($role);
            $current = trim((string) ($row['LABEL_TEXT'] ?? ''));
            if (!VisibilityAgreementLabels::needsUpdate($current, $expected)) {
                $skipped[] = $role;
                continue;
            }

            if ($dryRun) {
                $updated[] = $role . ' (dry-run)';
                continue;
            }

            $result = AgreementTable::update($agreementId, ['LABEL_TEXT' => $expected]);
            if (!$result->isSuccess()) {
                throw new \RuntimeException(
                    $role . ':' . $agreementId . ': ' . implode('; ', $result->getErrorMessages())
                );
            }
            $updated[] = $role;
        }

        return [
            'updated' => $updated,
            'skipped' => $skipped,
            'missing' => $missing,
        ];
    }
}