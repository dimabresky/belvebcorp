# Agent Skills (belvebcorp)

Единый каталог скиллов для Cursor, Claude Code, Codex, Copilot и других агентов с поддержкой [Agent Skills](https://agentskills.io/).

## Скиллы

| Скилл | Назначение |
|-------|------------|
| [belveb-portal](./belveb-portal/SKILL.md) | Конвенции портала (структура, Vue, ajax, i18n, тесты) |
| [belveb-bitrix-core](./belveb-bitrix-core/SKILL.md) | Bitrix D7 API (HTTP, cache, events, …) |
| [belveb-bitrix-sql](./belveb-bitrix-sql/SKILL.md) | SQL и ORM |

Краткие обязательные правила — в корневом [AGENTS.md](../../AGENTS.md).

## Источник Bitrix Best Practice

Скиллы `belveb-bitrix-*` основаны на открытом репозитории [bitrix-tools/best-practice](https://github.com/bitrix-tools/best-practice) (статья на [Habr](https://habr.com/ru/companies/bitrix/articles/1111338/)). Файлы в `belveb-bitrix-core/rules/` и `belveb-bitrix-sql/rules/` (кроме `component-actions.md` и локального `routing.md`) — копия rule-файлов upstream на дату импорта; при обновлении сверяйте diff с upstream.

В репозитории upstream **нет отдельного файла LICENSE**; материалы опубликованы как открытый набор рекомендаций на GitHub. Мы не перепродаваем их как официальную документацию 1С-Битрикс; при расхождении приоритет у **AGENTS.md** и кода портала.

## Подключение агентами

| Агент | Как читает скиллы |
|-------|-------------------|
| **Cursor** | `AGENTS.md` + правило `.cursor/rules/agent-skills.mdc`; скиллы в `.agents/skills/` |
| **Claude Code** | `CLAUDE.md` → `AGENTS.md`; каталог `.claude/skills` → симлинк на `.agents/skills` |
| **GitHub Copilot** | `.github/copilot-instructions.md` → `AGENTS.md` и `.agents/skills` |
| **Codex / др.** | Указать путь `.agents/skills` или установить upstream-плагин Bitrix отдельно (наши скиллы уже адаптированы под belvebcorp) |