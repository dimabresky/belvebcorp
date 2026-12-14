<?php

namespace Belveb\User;

/**
 * Legacy cleanup for portal-created SHOW_* agreements and visibility agreement label sync.
 */
final class VisibilityConsentsInstaller
{
    /**
     * @return array{deactivated: list<string>, labels: array{updated: list<string>, skipped: list<string>, missing: list<string>}}
     */
    public function install(): array
    {
        try {
            return [
                'deactivated' => [],
                'labels' => (new VisibilityAgreementLabelSync())->sync(false),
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