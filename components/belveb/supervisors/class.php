<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Main\ArgumentException;
use Bitrix\Main\Engine\ActionFilter\Authentication;
use Bitrix\Main\Engine\ActionFilter\Csrf;
use Bitrix\Main\Engine\ActionFilter\HttpMethod;
use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\Error;
use Bitrix\Main\Errorable;
use Bitrix\Main\ErrorCollection;
use Bitrix\Main\Page\Asset;

class BelvebSupervisorsComponent extends CBitrixComponent implements Controllerable, Errorable
{
    private const TABS = ['council', 'committees'];

    private ErrorCollection $errors;

    public function __construct($component = null)
    {
        parent::__construct($component);
        $this->errors = new ErrorCollection();
    }

    public function configureActions(): array
    {
        return [
            'content' => [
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
     * @return array{html: string}
     */
    public function contentAction(string $tab): array
    {
        if (!in_array($tab, self::TABS, true)) {
            throw new ArgumentException('Unknown tab', 'tab');
        }

        return ['html' => $this->fragment($tab)];
    }

    public function executeComponent(): void
    {
        global $USER;
        if (!is_object($USER) || $USER->IsAuthorized() !== true) {
            return;
        }

        $asset = Asset::getInstance();
        $asset->addCss(SITE_TEMPLATE_PATH . '/components/bitrix/news.list/board/style.css');
        $asset->addJs(SITE_TEMPLATE_PATH . '/components/bitrix/news.list/board/script.js');
        $asset->addCss('/local/components/belveb/committees/templates/.default/style.css');
        $asset->addJs('/local/components/belveb/committees/templates/.default/script.js');
        $this->arResult = [
            'ACTIVE' => 'council',
            'HTML' => $this->fragment('council'),
        ];
        $this->includeComponentTemplate();
    }

    private function fragment(string $tab): string
    {
        global $APPLICATION;
        if (!is_object($APPLICATION)) {
            return '';
        }

        ob_start();
        if ($tab === 'council') {
            $path = $this->councilPath();
            if ($path !== null) {
                include $path;
            }
        } else {
            $APPLICATION->IncludeComponent('belveb:committees', '', [], false);
        }

        return (string) ob_get_clean();
    }

    private function councilPath(): ?string
    {
        $root = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
        if ($root === false || !defined('SITE_TEMPLATE_PATH')) {
            return null;
        }
        $path = $root . SITE_TEMPLATE_PATH . '/pages/supervisory-list.php';
        $real = realpath($path);
        $directory = realpath($root . SITE_TEMPLATE_PATH . '/pages');
        if (
            $real === false
            || $directory === false
            || !is_file($real)
            || !str_starts_with($real, $directory . DIRECTORY_SEPARATOR)
        ) {
            return null;
        }

        return $real;
    }
}
