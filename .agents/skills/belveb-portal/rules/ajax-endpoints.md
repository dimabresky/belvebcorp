# AJAX вне компонента

## Когда использовать `ajax/`

Только точечные **внешние** эндпоинты, не привязанные к UI одного компонента. Действия того же компонента — `*Action()` + `runComponentAction` (см. `belveb-bitrix-core` → `component-actions.md`).

## Правила

- До работы с запросом — проверка авторизации Bitrix.
- **Гость:** HTTP **403**, JSON `{"error":"forbidden"}`, без `AuthForm`.
- Общий фильтр: `Belveb\AjaxAccessEvents` на `OnProlog` + явная проверка в файле эндпоинта.
- Компонентные actions: гость → **401**, JSON (prefilters).

## Не делать

- Не дублировать component action отдельным PHP в `ajax/`.
- Не читать вход через сырой `$_REQUEST` в новом коде компонента — `$this->request` (см. AGENTS.md).