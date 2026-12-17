---
name: belveb-bitrix-sql
description: Use for Bitrix SQL and ORM in belvebcorp — raw SQL via Connection, DataManager maps, Objectify, ORM queries/filters, writes, transactions. Use when implementing or reviewing DB access in php_interface classes or local modules.
---

# belvebcorp: Bitrix SQL / ORM

Правила унаследованы из [bitrix-tools/best-practice `bitrix-best-practice-sql`](https://github.com/bitrix-tools/best-practice/tree/main/skills/bitrix-best-practice-sql) (файлы в `rules/` — копия на момент адаптации). Сначала соблюдай **AGENTS.md** и ограничения модуля. Доменные таблицы портала — классы `*Table` в `php_interface/include/classes/` (суффикс из AGENTS.md).

## Выбор rule-файла

| Файл | Когда открывать |
|------|-----------------|
| [query-execution.md](rules/query-execution.md) | `Connection`, placeholders, `SqlHelper`, замена legacy `$DB`. |
| [orm-datamanager-map.md](rules/orm-datamanager-map.md) | `*Table extends DataManager`, `getMap()`, поля и связи. |
| [orm-objectify.md](rules/orm-objectify.md) | `EntityObject`, `Collection`, state, relations. |
| [orm-query-filter.md](rules/orm-query-filter.md) | `query()`, `getList()`, filters, `fetchObject()` / `fetch()`. |
| [orm-persistence-write.md](rules/orm-persistence-write.md) | `add`/`update`/`delete`, batch, merge, события ORM. |
| [transactions.md](rules/transactions.md) | `startTransaction`, commit/rollback, savepoints. |