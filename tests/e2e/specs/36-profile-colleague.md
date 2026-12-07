---
id: profile-colleague
title: Профиль коллеги (только просмотр)
paths:
  - components/belveb/profile.user/**/*
  - components/belveb/profile.header/**/*
  - components/belveb/employers.birthdays/**/*
  - php_interface/include/classes/User/ProfilePage.php
  - ui/people/person-card.php
  - templates/belvebcorp/header.php
  - tools/install_profile_colleague_route.php
urls:
  - /employers/birthdays/
  - /profile/
priority: normal
readonly: true
---

# Тест: Профиль другого сотрудника

## Описание

Страница `/profile/{ID}/` показывает карточку коллеги в том же виде, что и собственный профиль в режиме просмотра, но без редактирования, расчётного листка, согласий видимости и отсутствий. Доступна только авторизованным пользователям; несуществующий ID — 404.

## Предусловия

- Пользователь авторизован (сессия USER или admin)
- На `/employers/birthdays/` (вкладка «Ближайшие 7 дней» или «В этом месяце», если «Сегодня» пуста) есть карточка с именем-ссылкой на `/profile/{id}/` через `belveb-person-card`
- На стенде есть `/profile/user/index.php` с `belveb:profile.user` и выполнен `php tools/install_profile_colleague_route.php --apply` (urlrewrite)

## Шаги

1. Открыть `/employers/birthdays/`, HTTP 200 (навигация с `waitUntil: domcontentloaded`, как в других deterministic-тестах). Переключать вкладки периода при необходимости.
2. В `#employers-birthdays .birthdays-grid` найти ссылку `a[href^="/profile/"]`, у которой ID **не** равен `BX.message('USER_ID')` (не ссылка из шапки на свой профиль). Если такой нет — тест пропускается. Перейти по ней. HTTP 200, виден `#profile-header-app` и имя в `#profile-name`.
3. Убедиться, что нет кнопки «Редактировать профиль», «Расчетный листок», переключателей согласий видимости, блока вкладок ЛК (`.belveb-profile-tabs`, `#profile-tab-panel`) и текста «Мои бронирования» (личные избранное/бронирования/уведомления/награды зрителя не показываются).
4. Открыть `/profile/999999991/`. Ожидается HTTP 404 (страница «не найдена»), не форма входа.

## Критерии

- HTTP `/employers/birthdays/`: 200
- HTTP профиля коллеги: 200
- HTTP `/profile/999999991/`: 404
- Нет JS-ошибок на странице профиля коллеги