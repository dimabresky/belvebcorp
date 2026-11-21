<?php

namespace Belveb\Landing;

final class Form
{
    private const DEPTH = 6;

    private const CHILDREN = 40;

    private const ROWS = 30;

    /**
     * @param array<string, mixed> $schema
     * @param array<string, mixed> $values
     * @param array{add: string, remove: string, site: string, sessid: string} $labels
     */
    public static function render(array $schema, array $values, array $labels): string
    {
        if (($schema['type'] ?? '') !== FieldBuilder::OBJECT || ($schema['code'] ?? '') !== 'data') {
            return '';
        }

        $children = $schema['childs'] ?? [];
        if (!is_array($children)) {
            return '';
        }

        $title = htmlspecialcharsbx((string) ($schema['name'] ?? ''));
        $inner = self::block($children, $values, $labels, 0, '', false);

        return '<div class="adm-detail-content">'
            . ($title === '' ? '' : '<div class="adm-detail-title">' . $title . '</div>')
            . '<div class="adm-detail-content-wrap">' . $inner . '</div>'
            . '</div>';
    }

    /**
     * @param list<mixed> $children
     * @param array<string, mixed> $values
     * @param array{add: string, remove: string, site: string, sessid: string} $labels
     */
    private static function block(
        array $children,
        array $values,
        array $labels,
        int $depth,
        string $heading,
        bool $markTitle
    ): string {
        $html = '';
        $rows = $heading === '' ? '' : '<tr class="heading"><td colspan="2">' . $heading . '</td></tr>';
        $count = 0;
        $mark = $markTitle;
        foreach ($children as $child) {
            if (!is_array($child) || $count >= self::CHILDREN || $depth > self::DEPTH) {
                continue;
            }
            $count++;
            if (($child['multiple'] ?? false) === true) {
                $html .= self::rows($rows);
                $rows = '';
                $html .= self::multiple($child, $values, $labels, $depth);
                continue;
            }
            $source = false;
            if (
                $mark
                && ($child['type'] ?? '') === FieldBuilder::SIMPLE
                && (string) ($child['type_value'] ?? FieldBuilder::STRING) === FieldBuilder::STRING
            ) {
                $source = true;
                $mark = false;
            }
            $rows .= self::single($child, $values, $labels, $depth, $source);
        }

        return $html . self::rows($rows);
    }

    private static function rows(string $rows): string
    {
        if ($rows === '') {
            return '';
        }

        return '<table class="adm-detail-content-table"><tbody>' . $rows . '</tbody></table>';
    }

    /**
     * @param array<string, mixed> $node
     * @param array<string, mixed> $values
     * @param array{add: string, remove: string, site: string, sessid: string} $labels
     */
    private static function single(array $node, array $values, array $labels, int $depth, bool $tabSource): string
    {
        $code = self::code($node);
        if ($code === '') {
            return '';
        }

        $name = htmlspecialcharsbx((string) ($node['name'] ?? $code));
        $value = $values[$code] ?? null;
        if (($node['type'] ?? '') === FieldBuilder::OBJECT) {
            $children = is_array($node['childs'] ?? null) ? $node['childs'] : [];

            return '<tr class="belveb-field" data-code="' . htmlspecialcharsbx($code) . '" data-kind="object" data-multiple="N">'
                . '<td colspan="2">'
                . '<div data-list><div data-item>'
                . self::block($children, is_array($value) ? $value : [], $labels, $depth + 1, $name, false)
                . '</div></div></td></tr>';
        }
        if (($node['type'] ?? '') !== FieldBuilder::SIMPLE) {
            return '';
        }

        return self::line(
            $code,
            $name,
            (string) ($node['type_value'] ?? FieldBuilder::STRING),
            $value,
            $labels,
            $tabSource
        );
    }

    /**
     * @param array<string, mixed> $node
     * @param array{add: string, remove: string, site: string, sessid: string} $labels
     */
    private static function multiple(array $node, array $values, array $labels, int $depth): string
    {
        $code = self::code($node);
        if ($code === '') {
            return '';
        }

        $kind = ($node['type'] ?? '') === FieldBuilder::OBJECT ? 'object' : 'simple';
        if ($kind === 'simple' && ($node['type'] ?? '') !== FieldBuilder::SIMPLE) {
            return '';
        }

        $name = htmlspecialcharsbx((string) ($node['name'] ?? $code));
        $children = is_array($node['childs'] ?? null) ? $node['childs'] : [];
        $typeValue = (string) ($node['type_value'] ?? FieldBuilder::STRING);
        $stored = $values[$code] ?? null;
        $rows = [];
        if (is_array($stored)) {
            foreach ($stored as $row) {
                $rows[] = $row;
                if (count($rows) >= self::ROWS) {
                    break;
                }
            }
        }

        $tabs = '';
        $panels = '';
        foreach ($rows as $index => $row) {
            $tabs .= self::tab(self::caption($kind, $children, $row, $index), $labels['remove'], $index === 0);
            $panels .= self::panel($kind, $children, $typeValue, $name, $row, $labels, $depth, $index === 0);
        }

        return '<div class="belveb-field adm-detail-content" data-code="' . htmlspecialcharsbx($code) . '" data-kind="' . $kind . '" data-multiple="Y">'
            . '<div class="adm-detail-title">' . $name . '</div>'
            . '<div class="adm-detail-tabs-block" data-tabs>' . self::plus($labels['add']) . $tabs . '</div>'
            . '<div class="adm-detail-content-wrap" data-list>' . $panels . '</div>'
            . '<div data-prototype style="display:none">'
            . self::tab(htmlspecialcharsbx((string) (count($rows) + 1)), $labels['remove'], false)
            . self::panel($kind, $children, $typeValue, $name, $kind === 'object' ? [] : '', $labels, $depth, false)
            . '</div></div>';
    }

    private static function plus(string $add): string
    {
        return '<span class="adm-detail-tab" data-add title="' . htmlspecialcharsbx($add) . '" onclick="return BelvebLandingForm.add(this)">+</span>';
    }

    private static function tab(string $label, string $remove, bool $active): string
    {
        return '<span class="adm-detail-tab' . ($active ? ' adm-detail-tab-active' : '') . '" data-tab onclick="return BelvebLandingForm.tab(this)">'
            . '<span data-tab-label>' . $label . '</span>'
            . '</span>';
    }

    /**
     * @param list<mixed> $children
     * @param array{add: string, remove: string, site: string, sessid: string} $labels
     */
    private static function panel(
        string $kind,
        array $children,
        string $typeValue,
        string $name,
        mixed $row,
        array $labels,
        int $depth,
        bool $open
    ): string {
        $body = $kind === 'object'
            ? self::block($children, is_array($row) ? $row : [], $labels, $depth + 1, '', true)
            : self::rows(self::line('', $name, $typeValue, $row, $labels, $typeValue === FieldBuilder::STRING));

        return '<div class="adm-detail-content" data-item' . ($open ? '' : ' style="display:none"') . '>'
            . '<input type="button" class="deleted-button" value="X" title="' . htmlspecialcharsbx($labels['remove']) . '" onclick="return BelvebLandingForm.remove(this)">'
            . $body
            . '</div>';
    }

    /**
     * @param array{add: string, remove: string, site: string, sessid: string} $labels
     */
    private static function line(
        string $code,
        string $name,
        string $typeValue,
        mixed $value,
        array $labels,
        bool $tabSource
    ): string {
        $classes = [];
        if ($code !== '') {
            $classes[] = 'belveb-field';
        }
        $field = $classes === [] ? '' : ' class="' . implode(' ', $classes) . '"';
        if ($code !== '') {
            $field .= ' data-code="' . htmlspecialcharsbx($code) . '" data-kind="simple" data-multiple="N"';
        }
        $top = $typeValue === FieldBuilder::HTML || $typeValue === FieldBuilder::TEXTAREA ? ' adm-detail-valign-top' : '';

        return '<tr' . $field . '>'
            . '<td class="adm-detail-content-cell-l' . $top . '">' . $name . ':</td>'
            . '<td class="adm-detail-content-cell-r">' . self::control($typeValue, $value, $labels, $tabSource) . '</td>'
            . '</tr>';
    }

    /**
     * @param array{add: string, remove: string, site: string, sessid: string} $labels
     */
    private static function control(string $typeValue, mixed $value, array $labels, bool $tabSource): string
    {
        $source = $tabSource && $typeValue === FieldBuilder::STRING
            ? ' data-tab-source oninput="return BelvebLandingForm.label(this)"'
            : '';

        if ($typeValue === FieldBuilder::BOOLEAN) {
            $checked = $value === true || $value === 1 || $value === '1' || $value === 'Y' ? ' checked' : '';

            return '<input type="checkbox"' . $checked . '>';
        }

        if ($typeValue === FieldBuilder::HTML || $typeValue === FieldBuilder::TEXTAREA) {
            return '<textarea cols="50" rows="8">' . htmlspecialcharsbx(is_string($value) ? $value : '') . '</textarea>';
        }

        $text = htmlspecialcharsbx(is_string($value) || is_int($value) ? (string) $value : '');
        if ($typeValue !== FieldBuilder::FILE) {
            return '<input type="text" size="50" value="' . $text . '"' . $source . '>';
        }

        return '<input type="text" size="40" value="' . $text . '"' . $source . '>'
            . '<input type="button" class="adm-btn" value="..." onclick="return BelvebLandingForm.file(this)"'
            . ' data-site="' . htmlspecialcharsbx($labels['site']) . '" data-sessid="' . htmlspecialcharsbx($labels['sessid']) . '">';
    }

    /**
     * @param list<mixed> $children
     */
    private static function caption(string $kind, array $children, mixed $row, int $index): string
    {
        $text = '';
        if ($kind === 'simple') {
            $text = is_string($row) || is_int($row) ? trim((string) $row) : '';
        } elseif (is_array($row)) {
            foreach ($children as $child) {
                if (!is_array($child) || ($child['type'] ?? '') !== FieldBuilder::SIMPLE) {
                    continue;
                }
                if ((string) ($child['type_value'] ?? '') !== FieldBuilder::STRING) {
                    continue;
                }
                $code = self::code($child);
                $value = $row[$code] ?? '';
                if (is_string($value) && trim($value) !== '') {
                    $text = trim($value);
                    break;
                }
            }
        }
        if ($text === '') {
            return htmlspecialcharsbx((string) ($index + 1));
        }
        if (mb_strlen($text) > 40) {
            $text = mb_substr($text, 0, 40) . '…';
        }

        return htmlspecialcharsbx($text);
    }

    /**
     * @param array<string, mixed> $node
     */
    private static function code(array $node): string
    {
        $code = $node['code'] ?? '';
        if (!is_string($code) || preg_match('/^[a-z][a-z0-9_]{0,40}$/', $code) !== 1) {
            return '';
        }

        return $code;
    }
}
