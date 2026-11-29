<?php

namespace Belveb\User;

/**
 * Legacy cleanup for portal-created SHOW_* agreements. Safe no-op when none remain.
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
                'deactivated' => [],
            ];
        } catch (\Throwable $exception) {
            $message = $exception->getMessage();
            if ($message !== '') {
                AddMessage2Log($message, 'belveb.consent');
            }

            throw $exception;
        }
    }
}