# AGENTS.md — разработка belvebcorp

Инструкции для разработки проекта **belvebcorp** (корпоративный портал belveb) на Bitrix Framework. Следуй этому файлу, если пользователь явно не попросил иное. Для отдельного модуля действует его собственный `AGENTS.md`, если он есть.

## Платформа

Проект работает на **1С-Битрикс: Управление сайтом**, редакция **«Стандарт»**, ядро **≥ 26.800.0**.

- Пиши код в архитектуре Bitrix Framework: штатные модули, события, компоненты, агенты, опции модуля.
- Новый код использует **API ядра D7** (`Bitrix\Main` и пространства имён нужных модулей): `Loader`, `EventManager`, `Application`, ORM (`DataManager`), файловый и HTTP API ядра.
- Классы ядра и проекта подключай через `use`.
- Ядро, обновления и чужие модули не патчить. Поведение расширяй событиями, настройками или локальным модулем.
- Секреты (пароли, ключи API, `dbconn.php`, `.settings.php`) в репозиторий не класть. Их место — опции модуля на стенде или окружение.

## Принципы

### KISS

- Делай минимальное изменение, которое закрывает задачу.
- Повторяй соседний код проекта: имена, namespace, расположение файлов.
- Не добавляй фреймворк, контейнер зависимостей или слой абстракций, пока в задаче нет второй реализации.

### DRY

- Одна операция — одно место: сервис или публичный API модуля.
- Общие хелперы сайта собирай в одном классе `local/php_interface/include/classes/Utils.php`. Если он разрастается вокруг одной области, выноси отдельный `*Service`.
- Шаблон компонента показывает данные. Расчёты, очереди и интеграции живут в `php_interface` или в модуле.

### SOLID

- **S** — один класс отвечает за одну область. Обработчик события тонкий: читает данные события и вызывает сервис.
- **O** — новое поведение добавляется новым обработчиком, сервисом или модулем. Существующие классы не переписываются ради частного случая.
- **L (LSP)** — наследник и реализация сохраняют контракт базового типа: те же предусловия, тот же результат, без скрытых исключений и побочных эффектов. Реализации одного интерфейса взаимозаменяемы.
- **I** — интерфейс маленький. Клиент не реализует методы, которые ему не нужны. Интерфейс заводи только когда реализаций больше одной.
- **D** — сервис зависит от узкого контракта, а не от шаблона, `$_REQUEST` и глобального состояния. В `php_interface` приняты статические методы `*Events` / `*Service` / `Utils`. Конструктор — для новых нестатических сервисов модуля.

В `php_interface` роли такие:

| Суффикс | Роль |
|---------|------|
| `*Events` | обработчик события Bitrix |
| `*Service` | доменная операция |
| `*Agent` | агент и пакетная работа |
| `*Table` | ORM D7 (`DataManager`) |

### LSP

Подстановка типа обязательна и для своих классов, и для наследников API Битрикс. Метод с той же сигнатурой, что у `CModule` или `DataManager`, сохраняет видимость и смысл родителя. Вызывающий код работает с наследником так же, как с базовым классом.

## Куда класть код

Кастомный код сайта живёт в `local/`.

| Задача | Путь |
|--------|------|
| Шаблон сайта | `local/templates/belvebcorp/` |
| События, сервисы, агенты сайта | `local/php_interface/` |
| Бизнес-логика бронирования | `local/php_interface/include/classes/Booking/` |
| Общая разметка интерфейса | `local/ui/<область>/` (пример: `local/ui/booking/`) |
| Общие хелперы | `local/php_interface/include/classes/Utils.php` |
| Глобальные функции | `local/php_interface/include/functions.php` |
| Автозагрузка своих классов | `local/php_interface/include/include.php` |
| Константы проекта | `local/php_interface/include/constants.php` |
| Значения окружения | `local/.env` |
| Регистрация событий | `local/php_interface/include/events.php` |
| Разовые скрипты, миграции, ручной запуск агентов | `local/tools/` |
| Точечные AJAX-эндпоинты вне компонента | `local/ajax/` |
| Свои компоненты | `local/components/<namespace>/` |
| Модуль со своей установкой | `local/modules/<vendor>.<name>/` |

Скрипт в `local/ajax/` — вход снаружи: вебхук, ответ платёжной системы, чужой сервис. Запрос интерфейса самого компонента сюда не кладётся. До чтения запроса скрипт проверяет вход в Битрикс. Гость получает HTTP 403 и JSON `{"error":"forbidden"}`. Форму авторизации в этот ответ не отдавать: `AuthForm` не вызывать. Общая проверка — `Belveb\AjaxAccessEvents` на `OnProlog`, плюс явный вызов в файле эндпоинта. Метод POST проверяет сам эндпоинт. Признак `sessid` в HTML не класть: ядро может обновить сессию, а копия в разметке останется старой. Вход уже проверен отдельно.

Класс вне модуля регистрируй в `Loader::registerAutoLoadClasses` внутри `include.php`. Каталог `php_interface` не является PSR-4-автозагрузкой. Класс бронирования лежит в `classes/Booking/`, namespace `Belveb\Booking`, и регистрируется там же отдельной строкой.

При создании инфоблока режим просмотра разделов и элементов ставь совместный: `LIST_MODE` = `C`.

`init.php` только подключает `include/include.php`. Автозагрузка живёт там. `include.php` подключает `functions.php` и, если файл есть, `constants.php` до регистрации классов и событий. Глобальные функции сайта живут в `functions.php`. Классовые хелперы остаются в `Utils.php`. Регистрация событий — в `include/events.php`. Реализация обработчиков — в классах `*Events`. Обработчики модуля остаются внутри модуля.

Модуль заводи, когда нужны установка и удаление, своя схема данных или отдельная версия. Код сайта без этого остаётся в `php_interface`.

Доступ к данным — через ORM D7 и Data-классы модулей (`Bitrix\Iblock`, `Bitrix\Main\ORM`). Компонент готовит данные для шаблона. `template.php` их выводит.

Стиль: PSR-1 и PSR-12. В модулях ещё и PSR-4: `lib/` соответствует namespace модуля. Один класс, интерфейс или трейт — один файл. Классы — `PascalCase`, методы — `camelCase`, константы — `UPPER_CASE`.

Языковые файлы шаблона ядро подключает само. `script.js`, `style.css` и их минифицированные версии — тоже; куда класть Vue и чужие файлы, написано в разделе «Компоненты и Vue».

## Фразы

Строка, которую видит человек, живёт в `lang/ru`: текст, `alt`, `placeholder`, `aria-label`. В PHP её нет. Ключ — `BELVEB_<ОБЛАСТЬ>_<ИМЯ>` в `UPPER_SNAKE`. Сейчас язык один: `ru`.

Если файл фраз лежит по пути Битрикса, в шаблоне пиши только `GetMessage('КОД')`. Своё подключение языкового файла, обёртка вокруг `GetMessage` и `htmlspecialcharsbx` вокруг фразы не нужны. Ядро само находит файл при первом `GetMessage` из этого php: ближайший каталог `lang`, затем `lang/<язык>/<хвост пути>`.

| Место | Файл фраз |
|--------|-----------|
| Шаблон сайта | `local/templates/belvebcorp/lang/ru/`, путь повторяет php-файл. Для `pages/home.php` это `lang/ru/pages/home.php` |
| `description.php` шаблона | `lang/ru/description.php` рядом с каталогом шаблона. Ядро ещё вызывает `Loc::loadLanguageFile` до `include` |
| Шаблон компонента | `lang/ru/<имя файла>` рядом с шаблоном |

`Loc::loadMessages($file)` и `Loc::getMessage` — только когда фразу надо взять из файла, который от текущего php не находится. В шаблонах сайта такого места сейчас нет. Своя функция вокруг языкового метода не нужна: поиск файла идёт по файлу в стеке вызова.

В классе, у которого свой файл фраз, `Loc::loadMessages(__FILE__)` стоит до объявления класса, сразу после `use`. Фразу не прячь в метод класса: в месте вывода пиши `Loc::getMessage`.

Ядро идёт от php-файла вверх и берёт **первый** каталог `lang`. Хвост пути после этого каталога попадает в `lang/<язык>/`. Вложенный `lang` внутри `pages/` или `classes/` становится первым и отрезает каталог из пути, поэтому его не создавай.

| Php-файл | Файл фраз |
|----------|-----------|
| `local/templates/belvebcorp/pages/resources.php` | `local/templates/belvebcorp/lang/ru/pages/resources.php` |
| `local/php_interface/include/classes/ResourcesIblockInstaller.php` | `local/php_interface/include/lang/ru/classes/ResourcesIblockInstaller.php` |

Компоненты остаются по стандарту Битрикс: свой `lang/ru/` рядом с файлом компонента или его шаблона (`class.php`, `.description.php`, `template.php`). Фразы компонента в общий `lang` шаблона или `php_interface` не переносить. У модуля свой `lang/ru/` в корне модуля, как в разделе «Модули».

## Константы

Константы проекта определяются в `local/php_interface/include/constants.php`. Значение константы берётся из переменной файла `local/.env`. `belvebEnv()` в `functions.php` — единственное место разбора `.env`: она возвращает сырую строку или пустую строку, если переменной нет. `constants.php` только вызывает `define()`.

```php
define('BELVEB_CATALOG_IBLOCK_ID', belvebEnv('BELVEB_CATALOG_IBLOCK_ID'));
```

- Имя константы и имя переменной в `.env` совпадают и пишутся в `UPPER_CASE`.
- Код сервисов, компонентов и модулей использует константу. Приведение типа делает код, который константу читает.
- `.env` содержит секреты и стендовые идентификаторы и в репозиторий не входит. Список имён переменных без значений хранится в `.env.example`.

## Модули в `local/modules/`

Локальный модуль — полноценное решение Bitrix Framework, совместимое с редакцией «Стандарт» и ядром ≥ 26.800.0.

```text
local/modules/<vendor>.<name>/
  include.php
  options.php
  default_option.php
  install/
    index.php
    version.php
    db/mysql/install.sql
    db/mysql/uninstall.sql
  lib/
  lang/ru/
```

- Класс установки наследует `CModule`. `installDB`, `unInstallDB`, `installFiles`, `unInstallFiles` объявляй `public`, как в родителе.
- `DoInstall` / `DoUninstall` ставят и снимают модуль целиком: файлы, таблицы, события, опции, агенты.
- `unInstallDB` удаляет таблицы и опции, которые создал модуль.
- Классы лежат в `lib/`. Модуль перечисляет их в `include.php` через `Loader::registerAutoLoadClasses` и снимает автоматический PSR-4. Новый класс добавляй в эту карту.
- Страница модуля — компонент Bitrix. `class.php` подключает модуль через `Loader::includeModule`, собирает `arResult` сервисом модуля и вызывает `includeComponentTemplate()`. Шаблон только выводит данные. Компонент не подключает классы через `require`.
- Действия интерфейса модуля — `\Bitrix\Main\Engine\Controller` в `lib/Controller/`, регистрация в `.settings.php`. Клиент вызывает `BX.ajax.runAction`. Правила остаются в `lib/Domain/`; контроллер и шаблон их не копируют.
- Интерактив компонентов — по разделу «Компоненты и Vue». Отдельная сборка Vue не используется.
- Исходники компонентов модуля лежат в `install/` и копируются установщиком. Общую разметку клади в `local/ui/` или в отдельный компонент, как в разделе «Компоненты и Vue». Правка только установленной копии в `local/components` пропадёт при переустановке. Скрипты бронирования так не ставятся: они лежат в `local/templates/belvebcorp/js/booking` и подключаются через `$this->addExternalJs`.
- Таблицы — ORM D7. SQL установки и удаления лежит в `install/db/mysql/`.
- События модуля регистрируй через `\Bitrix\Main\EventManager` или `RegisterModuleDependences`. Обработчики остаются внутри модуля.
- Опции читай через API опций модуля. Значения по умолчанию — в `default_option.php`.
- Пользовательские строки — в `lang/ru/`.
- Публичные файлы копирует `installFiles()` и удаляет `unInstallFiles()`.

Имя модуля: `<vendor>.<name>` в нижнем регистре. Namespace в `lib/` — PascalCase от этого имени.

## Вёрстка

- Вёрстку собирай через **Tailwind CSS CLI** (`tailwindcss` / `@tailwindcss/cli`). Стили шаблона и компонентов задавай утилитами Tailwind. Отдельный ручной CSS пиши только там, где утилиты не закрывают задачу.

### Кнопки

Типографика кнопок объявлена в `local/templates/belvebcorp/src/app.css`. Шрифт — Cera Pro Medium (`font-weight: 500`).

Два слоя. `text-button*` задаёт только шрифт и не задаёт цвет. `btn*` задаёт шрифт и коробку: высоту, отступы, скругление, фон и рамку. На кнопке с вариантом `btn-*` класс `text-button*` второй раз не ставь: вариант уже подключает нужный шрифт.

Готовая кнопка начинается с `btn`. Подходит и ссылке, и `<button>`. У `<button>` ставь `type="button"`, иначе внутри формы она отправит её. Ширина по содержимому; фиксированную ширину из макета добавляй рядом (`w-[212px]`, `w-full`).

| Вид | Классы | Шрифт |
|-----|--------|-------|
| Primary, залитая, высота 45px | `btn btn-primary` | 20px / 20px, трекинг −0.8px |
| Outline, контур, высота 40px | `btn btn-ghost` | 15px / 20px, трекинг −0.8px |
| Маленькая залитая, высота 30px | `btn btn-primary-sm` | 15px / 20px, трекинг −0.8px |

Только текст, когда коробки нет или она уже своя. Цвет задаёт компонент.

| Класс | Метрики | Когда |
|-------|---------|-------|
| `text-button-lg` | 20px / 20px, трекинг −0.8px | Подпись залитой кнопки, «Скачать отчёт» |
| `text-button` | 15px / 20px, трекинг −0.8px | Подпись контурной кнопки |
| `text-button-empty` | 20px / 22px, без трекинга | «Сбросить параметры», ссылка без рамки |

Обычное состояние текстовой кнопки — `text-button-empty text-primary`. Focus и disabled в макете меняют цвет, не метрики; отдельных классов состояния нет. Кнопка поиска без текста эти классы не использует.

## Компоненты и Vue

Интерфейс — Vue из ядра Bitrix (`ui.vue3`, BitrixVue). Отдельная сборка Vue не используется. Как устроено ядро: [Vue.js и Bitrix Framework](https://dev.1c-bitrix.ru/learning/course/index.php?COURSE_ID=176&INDEX=Y).

### Имя класса

Класс в `class.php` наследует `CBitrixComponent`. Имя заканчивается на `Component` и не повторяет пространство `belveb`: `BookingComponent`, `BookingRoomsComponent`. Вызов остаётся `belveb:booking`: ядро само находит класс в `class.php`. PHP-логика бронирования — `Belveb\Booking` в `local/php_interface`.

### HTTP-запрос

Параметры HTTP-запроса в компоненте читай из объекта D7 `Bitrix\Main\Request`, не из `$_GET`, `$_POST` и `$_REQUEST`. В классе компонента этот объект — `$this->request`, значение бери как элемент массива: `$this->request['name']`.

### Действия компонента

Запрос, который меняет или отдаёт данные того же компонента, — публичный метод `*Action` в `class.php`. Класс реализует `Bitrix\Main\Engine\Contract\Controllerable` и `Bitrix\Main\Errorable`. Отдельный файл в `local/ajax/` для такого запроса не заводить.

`configureActions()` без своих фильтров оставляет фильтры ядра: вход, методы `GET` и `POST`, проверка `sessid`. Гость получает HTTP 401 и JSON. Форму авторизации действие не рисует. `sessid` в HTML не класть: `BX.ajax.runComponentAction` подставляет его в момент вызова.

```javascript
BX.ajax.runComponentAction(component, action, {
    mode: 'class',
    signedParameters: signedParameters,
    data: data,
});
```

`component` — имя вызова, `signedParameters` — `getSignedParameters()`. Оба значения готовит `executeComponent()` и отдаёт шаблону. `listKeysSignedParameters()` перечисляет параметры вызова, которые действие читает из подписанного набора. Пустой список значит, что действие берёт только поля `data` и `$this->request`.

Успешный ответ — `response.data`. Ошибка приходит отклонённым промисом: текст в `errors[0].message`, код в `errors[0].code`. Текст собирает действие через `Error` и фразу из `lang/ru/class.php`.

Прогресс загрузки `BX.ajax.runComponentAction` не сообщает. Файл всё равно принимает метод `*Action`: `XMLHttpRequest` отправляет `FormData` на адрес действия (`/bitrix/services/main/ajax.php`, `mode=class`). `sessid` в этот запрос кладётся в момент отправки через `BX.bitrix_sessid()`, не при отрисовке страницы.

Скачивание — действие, которое возвращает `Bitrix\Main\Engine\Response\File`. Адрес собирается в момент клика с текущим `sessid`.

### Подключение

- Vue 3 шаблон бронирования подключает сам: `Extension::load('ui.vue3')`. Отдельного расширения с `config.php` нет. В `class.php` расширение не грузи.
- `script.js`, `script.min.js`, `style.css` и `style.min.css` в каталоге шаблона ядро подключает само. Повторно их не подключай.
- Чужой css и js в шаблоне компонента подключай через `$this->addExternalCss` и `$this->addExternalJs`. `$this` в шаблоне — объект шаблона компонента. Вне шаблона — раздел «Скрипты и стили вне компонента».

### Скрипты и стили вне компонента

Файл вне шаблона компонента — `local/ui/`, страница шаблона сайта, `php_interface` — не выводит `<link>` и `<script src>`. Подключение идёт через `\Bitrix\Main\Page\Asset`, как в [документации Asset](https://dev.1c-bitrix.ru/api_d7/bitrix/main/page/asset/index.php):

```php
use Bitrix\Main\Page\Asset;

$asset = Asset::getInstance();
$asset->addCss(SITE_TEMPLATE_PATH . '/js/modal/vue-final-modal.css');
$asset->addJs(SITE_TEMPLATE_PATH . '/js/datepicker/datepicker-full.min.js');
$asset->addString('<script>BX.namespace(\'Booking\');</script>', true);
```

- `addCss` и `addJs` попадают в `<head>`. Путь от корня сайта. `htmlspecialcharsbx` вокруг пути не нужен: ядро экранирует вывод само.
- Повторный вызов с тем же путём файл не дублирует.
- Скрипт, который зависит от предыдущего, добавляй следующим `addJs`. Локаль `datepicker-ru.js` идёт после `datepicker-full.min.js`.
- Короткий код без своего файла — `addString`. Второй аргумент `true` не даёт вставить ту же строку ещё раз. Место вывода по умолчанию — после скриптов ядра.
- В шаблоне компонента остаются `$this->addExternalCss` и `$this->addExternalJs`. `script.js` и `style.css` шаблона ядро подключает само.

### Где лежит Vue-компонент

Часть интерфейса, которую подключают из нескольких мест, не копируй в шаблоны. Оформляй её так:

- Свои данные и свой вызов — компонент Bitrix в `local/components/<namespace>/`. У модуля исходник компонента лежит в `install/components/` и копируется установщиком.
- Общая разметка или Vue-фрагмент без своего вызова — файл в `local/ui/<область>/`. Шаблон подключает его через `include`. Пример: `local/ui/booking/shared.php`.

Часть одного места остаётся рядом с ним:

- Часть одного компонента Битрикс: `templates/<шаблон>/ui/<имя>.php`. Файл подключает `template.php` через `include`.
- На весь шаблон один небольшой Vue-компонент: его можно описать прямо в `template.php`.

### Файл Vue-компонента

Один php, три места:

- `<template id="...">` — разметка. В строке JavaScript её нет.
- `<script>` — `BX.Vue3.BitrixVue.mutableComponent` и `template: '#id'`.
- `<style>` — только свои правила, если утилиты Tailwind не закрывают задачу.

Логика без разметки — файлы `local/templates/belvebcorp/js/booking`. Это не Vue-компонент. PHP-логика — `Belveb\Booking` в `php_interface`.

## Общие UI-компоненты

Общий кусок интерфейса — пара «PHP-partial + Vue» с одной и той же разметкой, если вывод нужен и с сервера. Компонент сам данные не грузит: всё приходит props. Каждое новое Vue-приложение копирует `mutableComponent` в `app.component` после `createApp`.

| Слой | Где |
|------|-----|
| Загрузчик | `local/ui/<имя>.php`, защита `if (defined('BELVEB_<ИМЯ>_UI')) return;` |
| Vue | `<template id>` и `BX.Vue3.BitrixVue.mutableComponent` в том же файле, крупный JS — `templates/belvebcorp/js/ui/` |
| PHP-вывод | хелпер в `php_interface/include/functions.php`, если нужен серверный рендер |
| Стили | `@layer components` в `templates/belvebcorp/src/app.css`, класс `.belveb-<имя>` |
| Фразы | `lang/ru` по пути partial или props из компонента |

Тег `belveb-*` — доменный элемент, `ui-*` — общий контрол.

Сейчас так устроены: `belveb-avatar`, `belveb-avatar-frame`, `belveb-person-card`, `ui-segmented`, `ui-choice-chips`, `ui-status-chip`, `ui-textarea`, `ui-modal`.

## Модальные окна и тосты

Оба слоя — готовые библиотеки, собранные в IIFE рядом с шаблоном сайта. Своего Vue в сборке нет: esbuild подменяет импорт `vue` на [`js/modal/vue-shim.js`](templates/belvebcorp/js/modal/vue-shim.js), а шим в момент выполнения читает `BX.Vue3`. Поэтому бандл грузится после `ui.vue3`. Зависимости и команды сборки — в [`templates/belvebcorp/package.json`](templates/belvebcorp/package.json). `node_modules` в git не входит, собранные `js` и `css` коммитятся.

### Модальное окно — vue-final-modal 5

Диалог — [vue-final-modal](https://vue-final-modal.org/) `^5.0.1`. В разметке страницы тег `<vue-final-modal>` не ставь. Общий компонент проекта — `ui-modal` в [`local/ui/modal.php`](ui/modal.php): он держит диалог в дереве страницы (`teleport-to` выключен) и ставит `z-index` 40, чтобы тост футера оставался сверху.

Сборка из каталога шаблона: `npm run build:modal`. Результат — `js/modal/vue-final-modal.js` и `js/modal/vue-final-modal.css`. Бандл публикует `BX.BelvebModal.install(app)`: подключает плагин и регистрирует `vue-final-modal` на этом приложении.

Страница бронирования уже делает это в [`js/booking/app.js`](templates/belvebcorp/js/booking/app.js): путь к бандлу лежит в `BX.Booking.modalJs`, `BX.loadScript` вызывается после `ui.vue3`, затем `install` и копирование `mutableComponent` в приложение. Разметку `ui-modal` подключает [`local/ui/booking/shared.php`](ui/booking/shared.php). Новое Vue-приложение с диалогом повторяет тот же порядок: `ui.vue3`, бандл, `BX.BelvebModal.install(app)`, компоненты из `BitrixVue`.

Открытие — `v-if` по своим данным. Закрытие приходит событием `close`.

```html
<ui-modal v-if="modal" panel-class="w-full max-w-[640px]" labelled-by="booking-confirm-heading" initial-focus="#booking-confirm-title" @close="modal = null">
    <!-- содержимое диалога -->
</ui-modal>
```

`panelClass` — классы панели, `labelledBy` — id заголовка, `initialFocus` — селектор первого поля.

### Тост — vue-sonner 2.0.9

Уведомление — [vue-sonner](https://vue-sonner.vercel.app/) ровно `2.0.9`. На сайте один `<Toaster>` в футере: [`footer.php`](templates/belvebcorp/footer.php) подключает [`local/ui/toast.php`](ui/toast.php). Второй тостер не монтируй и `toast()` из бандла в странице не вызывай.

Сборка: `npm run build:toast`. Результат — `js/toast/vue-sonner.js` и `js/toast/vue-sonner.css`. [`js/toast/boot.js`](templates/belvebcorp/js/toast/boot.js) грузит бандл через `BX.load` после `ui.vue3`. Вид уже задан: `unstyled`, Tailwind, иконки success и error. `richColors` не включай — цвета не из макета.

Вызов с любой страницы, из другого Vue-приложения и из консоли браузера:

```javascript
BX.BelvebToast.show('success', 'Готово: 12:30–15:30. Ваши коллеги получат уведомление о встрече.');
BX.BelvebToast.show('error', 'Время занято. Выберите другой слот');
```

Первый аргумент — `success` или `error`. Любое другое значение показывается как ошибка. Второй — готовый текст. Новую фразу клади в lang-файл, не в разметку. Вызов до монтирования тостера встаёт в очередь и показывается, когда футер готов. Плашка стоит снизу по центру и сама закрывается через 5 секунд.

## Конструктор страниц `belveb:landing`

Один компонент `belveb:landing`, отдельный вид — отдельный шаблон в `local/components/belveb/landing/templates/<имя>/`. Новый блок не заводит новый компонент. Страница вызывает шаблон и передаёт параметр `ITEMS`.

`ITEMS` — строка base64 с JSON `{data:{data: поля}}`. `Belveb\Landing\Payload` собирает и разбирает её. В шаблон попадает уже массив полей: `$arResult['DATA']`. Пустая или битая строка даёт пустой массив.

Поля шаблона описывает его `.parameters.php`: `FieldBuilder` и `Parameters::template()`. Корень схемы — объект с кодом `data`. Внутри — строка, текст, галочка, HTML, файл, вложенный объект и множественный список. Подписи полей — во фразах этого шаблона. Окно настроек рисует `Belveb\Landing\Form` и открывается только тому, кто может править страницу.

Шаблон выводит `$arResult['DATA']` и каждое значение пропускает через `Belveb\Landing\Values`: `text`, `html`, `file`, `link`, `color`, `anchor`, список — `rows`. Путь файла — от корня сайта, без `..`. Ссылка — `http(s)` или путь сайта. Расчёты и чужие данные в шаблон не класть. Вид блока — в `style.css` этого шаблона.

## Git и доставка

Основная ветка — **`main`**. Интеграционная ветка — **`dev`**.

```text
feat|fix|…  --PR-->  dev  --PR-->  main
```

1. Новая фича, исправление и любое другое изменение начинается с ветки от актуальной **`dev`** (`feat/…`, `fix/…`, `refactor/…`, `docs/…`, `chore/…`).
2. В **`dev`** код попадает только pull request из этой рабочей ветки.
3. В **`main`** код попадает только pull request из **`dev`**. Прямой pull request в `main` из рабочей ветки не открывать.
4. Коммиты — на английском, [Conventional Commits](https://www.conventionalcommits.org/en/v1.0.0/).
5. Merge pull request — после зелёных проверок и явного подтверждения, если работает агент.
6. Удалённую рабочую ветку удаляй после успешного merge.

Прямых коммитов в `dev` и `main` нет. Force-push — только по явной просьбе.
