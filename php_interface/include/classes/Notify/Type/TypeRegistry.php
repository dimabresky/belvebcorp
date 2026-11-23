<?php

namespace Belveb\Notify\Type;

final class TypeRegistry
{
    public static function get(string $code): ?TypeInterface
    {
        $class = self::map()[$code] ?? null;

        return $class !== null ? new $class() : null;
    }

    /**
     * @return list<string>
     */
    public static function codes(): array
    {
        return array_keys(self::map());
    }

    /**
     * @return array<string, class-string<TypeInterface>>
     */
    private static function map(): array
    {
        return [
            'meeting' => MeetingType::class,
            'birthday' => BirthdayType::class,
            'urgent' => UrgentType::class,
            'welcome' => WelcomeType::class,
        ];
    }
}
