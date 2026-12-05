# Component actions (belvebcorp)

Адаптация [bitrix-tools/best-practice `controller.md`](https://github.com/bitrix-tools/best-practice/blob/main/skills/bitrix-best-practice-core/rules/controller.md) под портал: AJAX действия компонента, а не отдельные `Engine\Controller` (кроме будущих `lib/Controller` локальных модулей).

## Правило

- UI-компонент с AJAX: класс `*Component extends CBitrixComponent implements Controllerable, Errorable` в `components/belveb/<имя>/class.php`; вызов с фронта — `BX.ajax.runComponentAction('belveb:<имя>', '<action>', …)`.
- **Не создавать** отдельный файл в `ajax/` для действий того же компонента — только `*Action()` в `class.php`.
- Публичный контракт — методы `<имя>Action()`; бизнес-логику выноси в `php_interface/include/classes/` (`*Service`, доменные классы), не раздувай action.
- Настраивай доступ через `configureActions()`: `prefilters` (`Authentication`, `HttpMethod`, `Csrf` и др.). В проекте чаще `configureActions()`, чем attributes — повторяй соседний компонент.
- Реализуй `Errorable`: `ErrorCollection` в конструкторе, `getErrors()`, `getErrorByCode()`; ошибки action — `addError(new Error(…))` или доменные коды как в соседних компонентах.
- Гость на action компонента: **HTTP 401**, JSON (через prefilters). Для точек в `ajax/` — см. skill `belveb-portal`, rule `ajax-endpoints.md` (**403**).
- Вход компонента: предпочитай `$this->request` (`Bitrix\Main\Request`) вместо `$_GET`/`$_POST`/`$_REQUEST`. Новый код — через `getPost()`, `getQuery()`, `getFile()`; legacy array-access в старых файлах не размножай.
- Не вставляй `sessid` в HTML — Bitrix подставляет при `runComponentAction`.
- Имена: компонент `belveb:имя` без дублирования namespace в имени PHP-класса.
- Если позже добавляешь **модуль** с API: `lib/Controller/` + `.settings.php`, `BX.ajax.runAction` — тогда следуй upstream `controller.md` для `Bitrix\Main\Engine\Controller`.

## Связанные rule-файлы

- [request.md](./request.md) — чтение query/post/JSON.
- [response.md](./response.md) — типы ответа (если action возвращает не массив).
- [error.md](./error.md) — контракт ошибок.
- [result.md](./result.md) — `Bitrix\Main\Result` из сервисов.
- [validation.md](./validation.md) — валидация входа.

## Пример

```php
use Bitrix\Main\Engine\ActionFilter\Authentication;
use Bitrix\Main\Engine\ActionFilter\Csrf;
use Bitrix\Main\Engine\ActionFilter\HttpMethod;
use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\Error;
use Bitrix\Main\Errorable;
use Bitrix\Main\ErrorCollection;

class ExampleComponent extends CBitrixComponent implements Controllerable, Errorable
{
    private ErrorCollection $errors;

    public function __construct($component = null)
    {
        parent::__construct($component);
        $this->errors = new ErrorCollection();
    }

    public function configureActions(): array
    {
        $secure = [
            'prefilters' => [
                new Authentication(),
                new HttpMethod([HttpMethod::METHOD_POST]),
                new Csrf(),
            ],
        ];

        return ['save' => $secure];
    }

    public function getErrors(): array
    {
        return $this->errors->toArray();
    }

    public function getErrorByCode($code): ?Error
    {
        return $this->errors->getErrorByCode($code);
    }

    public function saveAction(int $id): ?array
    {
        $result = ExampleService::save($id);
        if (!$result->isSuccess()) {
            $this->errors->add($result->getErrors());

            return null;
        }

        return $result->getData();
    }
}
```