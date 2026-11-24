<?php

namespace Belveb\Auth;

use Bitrix\Main\UserTable;

final class Account
{
    public static function idByLogin(string $login): int
    {
        $login = trim($login);
        if ($login === '' || mb_strlen($login) > 255) {
            return 0;
        }
        if (!UserTable::getEntity()->hasField('UF_AD_LOGIN')) {
            return 0;
        }
        $rows = UserTable::getList([
            'filter' => [
                '=ACTIVE' => 'Y',
                '=UF_AD_LOGIN' => $login,
            ],
            'select' => ['ID'],
            'limit' => 2,
        ])->fetchAll();
        if (count($rows) !== 1) {
            return 0;
        }

        return (int) $rows[0]['ID'];
    }
}
