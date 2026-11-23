<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Welcome\Presets;
use Belveb\Welcome\WelcomeException;
use Belveb\Welcome\WelcomeService;
use Bitrix\Main\Engine\ActionFilter\Authentication;
use Bitrix\Main\Engine\ActionFilter\Csrf;
use Bitrix\Main\Engine\ActionFilter\HttpMethod;
use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\Error;
use Bitrix\Main\Errorable;
use Bitrix\Main\ErrorCollection;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

class WelcomeGreetComponent extends CBitrixComponent implements Controllerable, Errorable
{
    private ErrorCollection $errors;

    public function __construct($component = null)
    {
        parent::__construct($component);
        $this->errors = new ErrorCollection();
    }

    public function configureActions(): array
    {
        return [
            'send' => [
                'prefilters' => [
                    new Authentication(),
                    new HttpMethod([HttpMethod::METHOD_POST]),
                    new Csrf(),
                ],
            ],
        ];
    }

    /**
     * @return list<Error>
     */
    public function getErrors(): array
    {
        return $this->errors->toArray();
    }

    public function getErrorByCode($code): ?Error
    {
        return $this->errors->getErrorByCode($code);
    }

    public function executeComponent(): void
    {
        global $USER;

        if (!is_object($USER) || $USER->IsAuthorized() !== true) {
            return;
        }

        $this->arResult = [
            'COMPONENT' => 'belveb:welcome.greet',
            'PRESETS' => Presets::forClient(),
        ];
        $this->includeComponentTemplate();
    }

    /**
     * @return array{id: int, userId: int}|null
     */
    public function sendAction(int $userId = 0, string $message = ''): ?array
    {
        global $USER;

        $fromId = is_object($USER) ? (int) $USER->GetID() : 0;
        try {
            $saved = WelcomeService::send($fromId, $userId, $message);
        } catch (WelcomeException $exception) {
            $this->fail($exception->error);

            return null;
        } catch (\Throwable $exception) {
            AddMessage2Log($exception->getMessage(), 'belveb.welcome.greet');
            $this->fail('internal');

            return null;
        }

        return [
            'id' => $saved['id'],
            'userId' => $userId,
        ];
    }

    private function fail(string $code): void
    {
        $key = 'BELVEB_WELCOME_ERROR_' . strtoupper($code);
        $message = (string) Loc::getMessage($key);
        if ($message === '') {
            $message = (string) Loc::getMessage('BELVEB_WELCOME_ERROR_INTERNAL');
        }
        $this->errors->setError(new Error($message !== '' ? $message : $key, $code));
    }
}
