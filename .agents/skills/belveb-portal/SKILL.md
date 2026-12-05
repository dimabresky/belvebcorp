---
name: belveb-portal
description: Use for belvebcorp-specific layout, Vue 3 in Bitrix, ajax/ security, i18n, env constants, landing component, local modules, tests and access matrix — when AGENTS.md points here or the task is portal/UI convention, not generic Bitrix API choice.
---

# belvebcorp: портал

Детализация **AGENTS.md** (жёсткие правила остаются там). Открой только нужные `rules/`.

## Выбор rule-файла

### project-layout.md

Куда класть код: `php_interface`, `components/belveb`, `ui/`, `tools/`, autoload через `include.php`.

### ajax-endpoints.md

Каталог `ajax/`, авторизация, `Belveb\AjaxAccessEvents`, коды 403/401.

### vue-ui.md

Vue 3 из ядра, `ui/*`, Tailwind, modal/toast, `Asset`.

### i18n.md

`lang/ru`, ключи `BELVEB_*`, anti-patterns для вложенного lang.

### env-and-constants.md

`belvebEnv()`, `constants.php`, без секретов в git.

### components-and-landing.md

Именование компонентов, `belveb:landing`, Payload/Values.

### modules-and-access.md

Локальные модули, инфоблоки, `config/access_matrix.json`.

### tests.md

Unit, booking-domain-check, E2E, маркеры `E2E-TEST-*`.