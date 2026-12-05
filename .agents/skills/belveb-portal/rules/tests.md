# Тесты

| Проверка | Команда |
|----------|---------|
| PHP unit | `php tests/unit/<Name>Test.php` (список — `.github/workflows/unit-tests.yml`) |
| Booking domain | `node tools/booking-domain-check.js` |
| E2E typecheck | `cd tests/e2e && npm ci && npm run typecheck` |
| E2E deterministic | `cd tests/e2e && npm run test:deterministic` |
| E2E access | `cd tests/e2e && npm run test:access` |

E2E spec: `tests/e2e/specs/*.md` — `readonly: true` без записи; `restore` / `readonly: false` — с откатом, AI-runner в CI пропускает. Маркеры данных: `E2E-TEST-*`, `E2E-NO-SUCH-*` — не трогать чужие.

Сборка перед PR при правках CSS/JS шаблона: `cd templates/belvebcorp && npm ci && npm run build:css` (+ modal/toast при необходимости). `composer install` в корне.

Git: ветки `feat|fix|…` → PR → `dev` → `main`; коммиты на английском, Conventional Commits.