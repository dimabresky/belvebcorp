<?php

namespace Belveb\Notify;

final class DispatchAgent
{
    private const CALL = '\\Belveb\\Notify\\DispatchAgent::run();';

    public static function run(): string
    {
        try {
            if (\Belveb\NotifyInstaller::tableReady()) {
                Dispatcher::runQueue();
            }
        } catch (\Throwable $exception) {
            AddMessage2Log($exception->getMessage(), 'belveb.notify');
        }

        return self::CALL;
    }
}
