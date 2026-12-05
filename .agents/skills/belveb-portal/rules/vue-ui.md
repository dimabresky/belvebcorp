# Vue и фронтенд

## Vue

- Только Vue **3 из ядра**: `Extension::load('ui.vue3')`, `BX.Vue3.BitrixVue`; отдельной сборки Vue нет.
- Общие блоки: `ui/<имя>.php` + `mutableComponent`.
- Теги: `belveb-*` (домен), `ui-*` (контролы).

## Стили и бандлы

- Tailwind: `templates/belvebcorp/`, `npm run build:css`; кнопки — `btn-*` / `text-button*` в `src/app.css`.
- Modal/toast: `npm run build:modal`, `build:toast`; тостер в футере — `BX.BelvebToast.show('success'|'error', текст)`.
- Скрипты вне шаблона компонента — `Bitrix\Main\Page\Asset::getInstance()` (`addCss`/`addJs`/`addString`), не сырые `<script>` в `php_interface`.
- `script.js` / `style.css` шаблона компонента подключает ядро само.

Курс Vue в Bitrix: [dev.1c-bitrix.ru COURSE_ID=176](https://dev.1c-bitrix.ru/learning/course/index.php?COURSE_ID=176&INDEX=Y).