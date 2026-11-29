<?php

namespace Belveb\User;

use Bitrix\Main\UserConsent\Internals\AgreementTable;

/**
 * Deactivates UserConsent agreements created by the portal installer (SHOW_* codes).
 * Does not create agreements and does not touch admin-configured visibility agreements.
 */
final class VisibilityConsentsInstaller
{
    /**
     * @return array{deactivated: list<string>}
     */
    public function install(): array
    {
        try {
            return [
                'deactivated' => $this->deactivateInstallerAgreements(),
            ];
        } catch (\Throwable $exception) {
            $message = $exception->getMessage();
            if ($message !== '') {
                AddMessage2Log($message, 'belveb.consent');
            }

            throw $exception;
        }
    }

    /**
     * @return list<string>
     */
    private function deactivateInstallerAgreements(): array
    {
        $done = [];
        foreach (VisibilityAgreements::INSTALLER_CODES as $code) {
            $row = AgreementTable::getList([
                'filter' => ['=CODE' => $code],
                'select' => ['ID', 'ACTIVE'],
                'limit' => 1,
            ])->fetch();
            if (!is_array($row)) {
                continue;
            }
            if ((string) ($row['ACTIVE'] ?? '') === 'N') {
                continue;
            }
            $id = (int) ($row['ID'] ?? 0);
            if ($id < 1) {
                continue;
            }
            $update = AgreementTable::update($id, ['ACTIVE' => 'N']);
            if ($update->isSuccess()) {
                $done[] = $code;
            }
        }

        return $done;
    }
}