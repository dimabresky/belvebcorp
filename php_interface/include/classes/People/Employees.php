<?php

namespace Belveb\People;

/**
 * Employees shown in the directory and on the birthday page.
 */
final class Employees
{
    /**
     * Active colleagues with a name. Search criteria stay with the caller.
     *
     * @return array<int|string, mixed>
     */
    public static function baseFilter(): array
    {
        return [
            '=ACTIVE' => 'Y',
            '@GROUPS.GROUP.STRING_ID' => ['employer', 'boss'],
            [
                'LOGIC' => 'OR',
                '!=NAME' => '',
                '!=LAST_NAME' => '',
            ],
        ];
    }
}
