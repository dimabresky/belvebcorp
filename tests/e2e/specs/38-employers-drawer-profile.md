---
id: employers-drawer-profile
title: Справочник — кнопка «Смотреть профиль» в шторке
paths:
  - components/belveb/employers.directory/**/*
  - php_interface/include/classes/User/ProfilePage.php
urls:
  - /employers/
priority: normal
readonly: true
---

# Тест: кнопка профиля в шторке телефонного справочника

В шторке `/employers/` (`belveb:employers.directory`) в шапке карточки под бейджем подразделения есть ссылка «Смотреть профиль» на страницу просмотра профиля коллеги `/profile/{id}/`. Для текущего пользователя в JSON и в ссылке — `/profile/`.

## Предусловия

- Авторизованный пользователь.
- На `/employers/` в `#employers-data` есть хотя бы один работник.

## Шаги

1. Открыть `/employers/`. HTTP 200, нет PHP/JS ошибок.
2. Прочитать `#employers-data`: у каждой записи есть непустой `profileUrl`; для записи с `id`, равным текущему пользователю, `profileUrl` равен `/profile/`, для остальных — `/profile/{id}/`.
3. Открыть шторку работника с `id`, отличным от текущего пользователя.
4. Проверить ссылку `#employers-drawer-profile` с текстом «Смотреть профиль» и `href`, совпадающим с `profileUrl` в JSON.
5. Закрыть шторку, открыть карточку текущего пользователя (если он есть в списке). Ссылка ведёт на `/profile/`.

## Ожидаемый результат

- Кнопка видна над вкладками «Контакты» / «О работнике».
- URL соответствует `ProfilePage` (свой профиль без id в пути).