<?php

namespace Belveb;

use Belveb\Booking\CompleteAgent;

/**
 * Registers booking maintenance agents. A second run keeps existing agents.
 */
final class BookingInstaller
{
    /**
     * @return array{created: list<string>}
     */
    public function install(): array
    {
        $created = [];
        $firstRun = (new \DateTime('+1 minute'))->format('d.m.Y H:i:s');
        if ($this->ensureAgent(CompleteAgent::getCall(), CompleteAgent::getInterval(), $firstRun)) {
            $created[] = 'agent:booking_complete';
        }

        return ['created' => $created];
    }

    public static function iblockReady(): bool
    {
        return \Belveb\Booking\BookingService::iblockReady();
    }

    private function ensureAgent(string $call, int $interval, string $firstRun): bool
    {
        $found = \CAgent::GetList(['ID' => 'ASC'], ['NAME' => $call])->Fetch();
        if (is_array($found)) {
            return false;
        }
        \CAgent::AddAgent($call, '', 'N', $interval, '', 'Y', $firstRun);

        return true;
    }
}