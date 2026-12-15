---
id: booking-mine-unique
title: Мои бронирования — без дублей в списках
paths:
  - components/belveb/booking.my/**/*
  - templates/belvebcorp/js/booking/**/*
  - php_interface/include/classes/Booking/BookingService.php
  - tests/e2e/tests/deterministic/booking-mine-unique.spec.ts
urls:
  - /booking/my/
  - /profile/bookings/
priority: normal
readonly: true
---

# Тест: «Мои бронирования» без дублей

## Описание

Проверка, что списки бронирований пользователя не содержат дублирующихся записей с одним `id`. Дубли ломают пагинацию и раскрытие карточек в «Предыдущих бронированиях» (Vue `:key="row.id"`).

Playwright: `tests/e2e/tests/deterministic/booking-mine-unique.spec.ts` — проект `deterministic`, `serial`, `workers: 1`, только чтение.

## Предусловия

- Пользователь с ролью USER авторизован (`playwright/.auth/user.json` после `role-user.setup.ts`).
- У пользователя есть история бронирований (активные и/или завершённые).

## Шаги выполнения

1. Открыть `/booking/my/`, дождаться `#booking-app` и `booking-my-bookings`.
2. Из `BX.Booking.mount(...)` в исходнике страницы извлечь `payload.bookings` и убедиться, что все `id` уникальны.
3. В payload проверить, что среди строк со `status === 'booked'` нет повторяющихся `id`.
4. В блоке «Предыдущие бронирования» (второй список на вкладке): сравнить видимые подписи карточек — нет дублей; по клику на первую карточку ровно один `button[aria-expanded="true"]`.
5. Открыть `/profile/bookings/`, убедиться в уникальности `id` в payload.
6. Если есть пагинация — перейти на страницу 2; отпечатки видимых карточек не пересекаются с отпечатками страницы 1.

## Ожидаемый результат

- Все `id` в серверном payload уникальны на обеих страницах.
- В «Предыдущих бронированиях» нет визуально одинаковых карточек; раскрывается одна строка.
- На `/profile/bookings/` между страницами пагинации нет повторяющихся карточек.

## Примечания

- Тест **read-only**: не создаёт и не отменяет брони.
- Регрессия: `BookingService::load(['mine' => true])` должен фильтровать статусы в каждом запросе и дедуплицировать после склейки.
- Селекторы E2E: `data-booking-section="previous|current"`, `data-booking-id` в `my-bookings.php`.
- При пустом payload тесты пропускаются (`test.skip`), а не падают.