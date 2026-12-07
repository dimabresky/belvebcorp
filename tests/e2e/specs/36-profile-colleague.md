---
id: profile-colleague
title: Профиль коллеги (только просмотр)
paths:
  - components/belveb/profile.user/**/*
  - components/belveb/profile.header/**/*
  - php_interface/include/classes/User/ProfilePage.php
urls:
  - /employers/
  - /profile/
priority: normal
readonly: true
---

# Тест: Профиль другого сотрудника

## Описание

Страница `/profile/{ID}/` показывает карточку коллеги в том же виде, что и собственный профиль в режиме просмотра, но без редактирования, расчётного листка, согласий видимости и отсутствий. Доступна только авторизованным пользователям; несуществующий ID — 404.

## Предусловия

- Пользователь авторизован (сессия USER или admin)
- На `/employers/` есть хотя бы одна строка со ссылкой на `/profile/{id}/`
- На стенде выполнен `php tools/install_profile_colleague_route.php --apply` (urlrewrite и `/profile/user/index.php`)

## Шаги

1. Открыть `/employers/`, HTTP 200. В таблице найти ссылку на профиль (`href` вида `/profile/число/`).
2. Перейти по первой такой ссылки. HTTP 200, виден `#profile-header-app` и имя в `#profile-name`.
3. Убедиться, что нет кнопки «Редактировать профиль», «Расчетный листок», переключателей согласий видимости.
4. Открыть `/profile/999999991/`. Ожидается HTTP 404 (страница «не найдена»), не форма входа.

## Критерии

- HTTP `/employers/`: 200
- HTTP профиля коллеги: 200
- HTTP `/profile/999999991/`: 404
- Нет JS-ошибок на странице профиля коллеги