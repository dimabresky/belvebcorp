# Routing (контекст belvebcorp)

В репозитории **нет** каталогов `routes/` и custom module routing — навигация через страницы Bitrix и компоненты. Полное правило upstream: [bitrix-tools/best-practice `routing.md`](https://github.com/bitrix-tools/best-practice/blob/main/skills/bitrix-best-practice-core/rules/routing.md).

## Когда читать upstream

Открывай upstream `routing.md`, только если добавляешь:

- локальный модуль с HTTP API через `install/routes/` и `/local/routes/`;
- `PublicPageController` или перенос legacy URL с `urlrewrite.php`.

## Кратко (если вводишь маршруты)

- Регистрация в `<module>/install/routes/` и подключение в `/local/routes/`.
- `RoutingConfigurator`, явные HTTP-методы, `Controller::class` + action name.
- Не дублируй AJAX компонента маршрутом, если достаточно `runComponentAction`.

## Интеграции Битрикс24 REST

REST вне коробки портала — не эти правила; см. [MCP для REST](https://apidocs.bitrix24.ru/ai-tools/mcp.html) (как в статье Bitrix Best Practice на Habr).