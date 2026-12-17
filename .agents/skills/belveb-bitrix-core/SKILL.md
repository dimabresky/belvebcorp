---
name: belveb-bitrix-core
description: Use when designing or reviewing Bitrix D7 PHP in belvebcorp — component AJAX actions, request/response, JSON, cache, events, options, logging, and related core APIs. Open only matching rules under rules/.
---

# belvebcorp: Bitrix core APIs

Правила в `rules/` — адаптация [bitrix-tools/best-practice `bitrix-best-practice-core`](https://github.com/bitrix-tools/best-practice/tree/main/skills/bitrix-best-practice-core); `component-actions.md` — под портал. Сначала **AGENTS.md**.

## Выбор rule-файла

| Файл | Когда открывать |
|------|-----------------|
| [component-actions.md](rules/component-actions.md) | `Controllerable` / `*Action()`, `configureActions()`, `BX.ajax.runComponentAction` (не `ajax/`). Модульный `Engine\Controller` — upstream [`controller.md`](https://github.com/bitrix-tools/best-practice/blob/main/skills/bitrix-best-practice-core/rules/controller.md). |
| [error.md](rules/error.md) | `Error`, `ErrorCollection`, коды ошибок, перенос ошибок между слоями и `AjaxJson`. |
| [request.md](rules/request.md) | `Request` / `HttpRequest`, `get()` / `getPost()` / `getJsonList()`, вместо `$_GET`/`$_POST` и сырого `php://input`. |
| [response.md](rules/response.md) | `HttpResponse`, `Json`, `AjaxJson`, redirect/file/html вместо ручных `header()` и `json_encode()`. |
| [loader.md](rules/loader.md) | `Loader::includeModule()` / `requireModule()`, optional integration и fail-fast. |
| [json.md](rules/json.md) | `Bitrix\Main\Web\Json` вместо прямых `json_encode()` / `json_decode()`. |
| [date-time.md](rules/date-time.md) | `Type\Date`, `Type\DateTime`, parse/format и user time. |
| [option.md](rules/option.md) | `Config\Option`, module options, feature flags в БД (не runtime-state). |
| [logger.md](rules/logger.md) | `Diag\Logger`, PSR-3, `.settings.php` `loggers`, вместо `AddMessage2Log()`. |
| [cache.md](rules/cache.md) | `Data\Cache`, `ManagedCache`, `TaggedCache`, TTL и tag invalidation. |
| [event.md](rules/event.md) | `Event`, `EventManager`, `EventResult`, подписки D7 и legacy boundary. |

Редко нужны (`rules/unused/`): [validation](rules/unused/validation.md), [service-locator](rules/unused/service-locator.md), [command](rules/unused/command.md), [result](rules/unused/result.md), [persistent-storage](rules/unused/persistent-storage.md), [http-client](rules/unused/http-client.md), [geo-ip](rules/unused/geo-ip.md), [jwt](rules/unused/jwt.md), [uuid-generator](rules/unused/uuid-generator.md), [uri](rules/unused/uri.md), [routing](rules/unused/routing.md).