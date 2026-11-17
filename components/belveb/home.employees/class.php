<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

class HomeEmployeesComponent extends CBitrixComponent
{
    public function onPrepareComponentParams($params): array
    {
        if (!is_array($params)) {
            $params = [];
        }
        $limit = (int) ($params['BIRTHDAYS_LIMIT'] ?? 4);
        $params['BIRTHDAYS_LIMIT'] = $limit > 0 ? $limit : 4;
        $list = trim((string) ($params['BIRTHDAYS_URL'] ?? ''));
        $params['BIRTHDAYS_URL'] = $list !== '' ? $list : '/employers/birthdays/';
        $params['AUTH_URL'] = trim((string) ($params['AUTH_URL'] ?? ''));

        return $params;
    }

    public function executeComponent(): void
    {
        global $USER;

        $guest = !is_object($USER) || $USER->IsAuthorized() !== true;
        $authUrl = (string) $this->arParams['AUTH_URL'];
        if ($authUrl === '') {
            $back = (string) $this->request->getRequestUri();
            if ($back === '' || str_contains($back, '://')) {
                $back = '/';
            }
            $authUrl = '/auth/?backurl=' . rawurlencode($back);
        }

        $this->arResult = [
            'GUEST' => $guest,
            'AUTH_URL' => $authUrl,
            'PARAMS' => [
                'BIRTHDAYS_LIMIT' => (int) $this->arParams['BIRTHDAYS_LIMIT'],
                'BIRTHDAYS_URL' => (string) $this->arParams['BIRTHDAYS_URL'],
            ],
        ];
        $this->includeComponentTemplate();
    }
}
