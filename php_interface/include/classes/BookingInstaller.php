<?php

namespace Belveb;

use Belveb\Booking\CompleteAgent;

/**
 * Registers booking maintenance agents. Re-runs update the configured interval when it changed.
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
        $change = $this->ensureAgent(CompleteAgent::getCall(), CompleteAgent::getInterval(), $firstRun);
        if ($change !== null) {
            $created[] = $change;
        }

        return ['created' => $created];
    }

    public static function iblockReady(): bool
    {
        return \Belveb\Booking\BookingService::iblockReady();
    }

    private function ensureAgent(string $call, int $interval, string $firstRun): ?string
    {
        $found = \CAgent::GetList(['ID' => 'ASC'], ['NAME' => $call])->Fetch();
        if (is_array($found)) {
            if ((int) $found['AGENT_INTERVAL'] !== $interval) {
                \CAgent::Update($found['ID'], ['AGENT_INTERVAL' => $interval]);

                return 'agent:booking_complete_interval';
            }

            return null;
        }
        \CAgent::AddAgent($call, '', 'N', $interval, '', 'Y', $firstRun);

        return 'agent:booking_complete';
    }
}