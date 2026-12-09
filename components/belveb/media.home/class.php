<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Departments\Access;
use Belveb\Media\Catalog;
use Belveb\Media\MediaException;
use Belveb\Media\Query;
use Bitrix\Main\Engine\ActionFilter\Authentication;
use Bitrix\Main\Engine\ActionFilter\Csrf;
use Bitrix\Main\Engine\ActionFilter\HttpMethod;
use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\Error;
use Bitrix\Main\Errorable;
use Bitrix\Main\ErrorCollection;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

class MediaHomeComponent extends CBitrixComponent implements Controllerable, Errorable
{
    private ErrorCollection $errors;

    public function __construct($component = null)
    {
        parent::__construct($component);
        $this->errors = new ErrorCollection();
    }

    /**
     * @param array<string, mixed> $arParams
     * @return array<string, mixed>
     */
    public function onPrepareComponentParams($arParams): array
    {
        $limit = (int) ($arParams['LIMIT'] ?? 4);
        $arParams['LIMIT'] = max(1, min(12, $limit > 0 ? $limit : 4));

        return $arParams;
    }

    public function configureActions(): array
    {
        return [
            'list' => [
                'prefilters' => [
                    new HttpMethod([HttpMethod::METHOD_POST]),
                    new Csrf(),
                    new Authentication(),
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
        return ['LIMIT'];
    }

    /**
     * Latest albums or every album of the period. 401 from the auth filter and `forbidden` are the lock state.
     *
     * @return array<string, mixed>|null null with an error code `date` or `unavailable`
     */
    public function listAction(): ?array
    {
        if (!Access::canView()) {
            $this->errors->setError(new Error(
                (string) Loc::getMessage('BELVEB_MEDIA_HOME_DENIED'),
                'forbidden'
            ));

            return null;
        }

        try {
            if (!Catalog::isAvailable()) {
                throw new MediaException('unavailable');
            }

            return $this->view(Query::fromInput([
                'from' => $this->request['from'],
                'to' => $this->request['to'],
            ]));
        } catch (MediaException $exception) {
            $this->errors->setError(new Error(
                (string) Loc::getMessage('BELVEB_MEDIA_HOME_ERR_' . strtoupper($exception->error)),
                $exception->error
            ));

            return null;
        }
    }

    public function executeComponent(): void
    {
        $back = (string) $this->request->getRequestUri();
        if ($back === '' || str_contains($back, '://') || str_starts_with($back, '//')) {
            $back = '/';
        }

        $guest = !Access::canView();
        $view = ['status' => 'error'];
        if (!$guest && Catalog::isAvailable()) {
            try {
                $view = $this->view(new Query());
            } catch (\Throwable $exception) {
                AddMessage2Log((string) $exception, 'belveb.media');
            }
        }

        $this->arResult = [
            'GUEST' => $guest,
            'AUTH_URL' => '/auth/?backurl=' . rawurlencode($back),
            'COMPONENT' => $this->getName(),
            'SIGNED' => $this->getSignedParameters(),
            'TODAY' => date('Y-m-d'),
            'VIEW' => $view,
        ];
        $this->includeComponentTemplate();
    }

    /**
     * @return array<string, mixed>
     */
    private function view(Query $query): array
    {
        $data = Catalog::galleries($query, (int) $this->arParams['LIMIT']);

        return [
            'status' => 'ready',
            'filtered' => $query->from !== '',
            'from' => $query->from,
            'to' => $query->to,
            'items' => $this->cards($data['items']),
            'total' => $data['total'],
            'foundWord' => (string) Loc::getMessagePlural('BELVEB_MEDIA_HOME_FOUND_WORD', $data['total']),
        ];
    }

    /**
     * @param list<array<string, mixed>> $items
     * @return list<array{id: int, title: string, url: string, cover: array{src: string, width: int, height: int}|null, badge: string, date: string, location: string}>
     */
    private function cards(array $items): array
    {
        $result = [];
        foreach ($items as $card) {
            $result[] = [
                'id' => (int) ($card['id'] ?? 0),
                'title' => (string) ($card['title'] ?? ''),
                'url' => (string) ($card['url'] ?? ''),
                'cover' => is_array($card['cover'] ?? null) ? $card['cover'] : null,
                'badge' => (string) ($card['badge'] ?? ''),
                'date' => (string) ($card['date'] ?? ''),
                'location' => (string) ($card['location'] ?? ''),
            ];
        }

        return $result;
    }
}
