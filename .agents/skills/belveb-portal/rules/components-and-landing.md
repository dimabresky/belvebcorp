# Компоненты и landing

- Компонент: класс `*Component` в `class.php`, вызов `belveb:имя` без дублирования namespace в имени класса.
- PSR-1/12; классы `PascalCase`, методы `camelCase`, константы `UPPER_CASE`.

## `belveb:landing`

- Один компонент; блок — шаблон `components/belveb/landing/templates/<имя>/`.
- `ITEMS` (base64 JSON) → `Belveb\Landing\Payload`; схема — `.parameters.php` (`FieldBuilder`); вывод — `Belveb\Landing\Values`.