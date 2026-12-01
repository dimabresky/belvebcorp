<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Auth\Account;
use Belveb\Auth\AuthConsentCookie;
use Belveb\Auth\AuthException;
use Belveb\Auth\ConsentSync;
use Belveb\UploadLog;
use Belveb\Auth\Consents;
use Belveb\Auth\Login;
use Belveb\Auth\LoginAgreementIds;
use Bitrix\Main\Application;
use Belveb\Auth\Settings;
use Bitrix\Main\Engine\ActionFilter\Csrf;
use Bitrix\Main\Engine\ActionFilter\HttpMethod;
use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\Error;
use Bitrix\Main\Errorable;
use Bitrix\Main\ErrorCollection;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

class AuthComponent extends CBitrixComponent implements Controllerable, Errorable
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
            'login' => [
                'prefilters' => [
                    new HttpMethod([HttpMethod::METHOD_POST]),
                    new Csrf(),
                ],
            ],
            'consentState' => [
                'prefilters' => [
                    new HttpMethod([HttpMethod::METHOD_POST]),
                    new Csrf(),
                ],
            ],
        ];
    }

    public function listKeysSignedParameters(): array
    {
        return [];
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
        global $USER, $APPLICATION;

        $back = Login::backUrl((string) $this->request['backurl']);
        if (is_object($USER) && $USER->IsAuthorized() === true) {
            LocalRedirect($back);
        }

        $APPLICATION->SetTitle((string) Loc::getMessage('BELVEB_AUTH_TITLE'));
        $this->arResult = [
            'COMPONENT' => 'belveb:auth',
            'AGREEMENTS' => Consents::rows(),
            'SUPPORT_EMAIL' => Settings::supportEmail(),
            'BACK_URL' => $back,
        ];
        $this->includeComponentTemplate();
    }

    /**
     * @return array{redirect: string}|null
     */
    public function loginAction(
        string $login = '',
        string $password = '',
        string $backurl = '/',
    ): ?array {
        $request = Application::getInstance()->getContext()->getRequest();
        $posted = LoginAgreementIds::fromRequest($request);
        try {
            $redirect = Login::attempt($login, $password, $posted, $backurl);
        } catch (AuthException $exception) {
            $this->fail($exception);

            return null;
        } catch (\Throwable $exception) {
            UploadLog::write('ad_logs', $exception->getMessage());
            AddMessage2Log($exception->getMessage(), 'belveb.consent');
            $this->fail();

            return null;
        }

        if (is_array($posted)) {
            AuthConsentCookie::syncFromLogin($posted, Consents::ids());
        }

        return ['redirect' => $redirect];
    }

    /**
     * @return array{ids: list<int>}|null
     */
    public function consentStateAction(string $login = ''): ?array
    {
        $login = trim($login);
        if ($login === '' || mb_strlen($login) > 255) {
            return ['ids' => []];
        }
        $userId = Account::idByLogin($login);
        if ($userId < 1) {
            return ['ids' => []];
        }

        return ConsentSync::state($userId);
    }

    private function fail(?AuthException $exception = null): void
    {
        $message = (string) Loc::getMessage('BELVEB_AUTH_ERROR_FAILED');
        if ($message === '') {
            $message = 'failed';
        }
        $context = $exception !== null ? $exception->context : [];
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        if ($context !== [] && Settings::debugFor($ip)) {
            $step = trim((string) ($context['step'] ?? ''));
            $text = trim((string) ($context['text'] ?? ''));
            $ad = trim((string) ($context['ad'] ?? ''));
            if ($ad === '' && (int) ($context['errno'] ?? 0) !== 0) {
                $ad = (string) (int) $context['errno'];
            }
            if ($step !== '' || $text !== '' || $ad !== '') {
                $message .= ' [' . $step . ': ' . $text;
                if ($ad !== '') {
                    $message .= ', ' . $ad;
                }
                $message .= ']';
            }
        }
        $this->errors->setError(new Error($message, 'failed'));
    }
}
