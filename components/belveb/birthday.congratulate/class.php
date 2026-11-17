<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Birthday\CongratException;
use Belveb\Birthday\Congratulations;
use Belveb\Birthday\Presets;
use Belveb\Birthday\Stickers;
use Bitrix\Main\Engine\ActionFilter\Authentication;
use Bitrix\Main\Engine\ActionFilter\Csrf;
use Bitrix\Main\Engine\ActionFilter\HttpMethod;
use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\Error;
use Bitrix\Main\Errorable;
use Bitrix\Main\ErrorCollection;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

class BirthdayCongratulateComponent extends CBitrixComponent implements Controllerable, Errorable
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
            'congratulate' => [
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

    /**
     * @return list<string>
     */
    protected function listKeysSignedParameters(): array
    {
        return [];
    }

    public function executeComponent(): void
    {
        global $USER;

        if (!is_object($USER) || $USER->IsAuthorized() !== true) {
            return;
        }

        $this->arResult = [
            'COMPONENT' => 'belveb:birthday.congratulate',
            'STICKERS' => Stickers::forClient(),
            'PRESETS' => Presets::forClient(),
        ];
        $this->includeComponentTemplate();
    }

    /**
     * @return array{id: int, userId: int, state: string}|null
     */
    public function congratulateAction(int $userId = 0, string $message = '', string $sticker = '', string $preset = ''): ?array
    {
        global $USER;

        $fromId = is_object($USER) ? (int) $USER->GetID() : 0;
        try {
            $saved = Congratulations::congratulate($fromId, $userId, $message, $sticker, $preset);
        } catch (CongratException $exception) {
            $this->fail($exception->error);

            return null;
        } catch (\Throwable $exception) {
            AddMessage2Log($exception->getMessage(), 'belveb.birthday');
            $this->fail('internal');

            return null;
        }

        return [
            'id' => $saved['id'],
            'userId' => $userId,
            'state' => 'done',
        ];
    }

    private function fail(string $code): void
    {
        $key = 'BELVEB_BIRTHDAY_ERROR_' . strtoupper($code);
        $message = (string) Loc::getMessage($key);
        if ($message === '') {
            $message = (string) Loc::getMessage('BELVEB_BIRTHDAY_ERROR_INTERNAL');
        }
        $this->errors->setError(new Error($message !== '' ? $message : $key, $code));
    }
}
