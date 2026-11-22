<?php

namespace Belveb\Departments;

/**
 * One department card: text, files, heads.
 */
final class Reader
{
    /**
     * @return array<string, mixed>|null
     */
    public static function item(string $key): ?array
    {
        $element = Catalog::find($key);
        if ($element === null) {
            return null;
        }
        $location = $element['location'];
        if ($location !== '' && self::fold($location) === self::fold($element['tag'])) {
            $location = '';
        }

        return [
            'id' => $element['id'],
            'code' => $element['code'],
            'name' => $element['name'],
            'sort' => $element['sort'],
            'active' => true,
            'sectionId' => $element['sectionId'],
            'group' => $element['group'],
            'tag' => $element['tag'],
            'location' => $location,
            'descriptionHtml' => (string) ($element['descriptionHtml'] ?? ''),
            'documents' => self::documents($element['fileIds']),
            'heads' => Employees::heads($element['id']),
            'employeeCount' => Employees::count($element['id']),
            'url' => Catalog::url($element),
        ];
    }

    public static function html(string $detail, string $detailType, string $preview, string $previewType): string
    {
        $detailHtml = self::asHtml($detail, $detailType);
        if ($detailHtml !== '') {
            return $detailHtml;
        }

        return self::asHtml($preview, $previewType);
    }

    private static function asHtml(string $text, string $type): string
    {
        $text = trim($text);
        if ($text === '') {
            return '';
        }
        if (strtolower($type) !== 'html') {
            $text = nl2br(htmlspecialcharsbx($text), false);
        } else {
            $text = htmlspecialchars_decode($text, ENT_QUOTES | ENT_HTML5);
        }

        return self::sanitize($text);
    }

    private static function sanitize(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }
        $sanitizer = new \CBXSanitizer();
        $sanitizer->SetLevel(\CBXSanitizer::SECURE_LEVEL_MIDDLE);
        $sanitizer->ApplyDoubleEncode(false);

        return trim($sanitizer->SanitizeHtml($html));
    }

    /**
     * @param list<int> $fileIds
     * @return list<array{id: int, name: string, ext: string, sizeText: string, date: string, url: string}>
     */
    private static function documents(array $fileIds): array
    {
        $documents = [];
        foreach ($fileIds as $fileId) {
            $file = \CFile::GetFileArray($fileId);
            if (!is_array($file)) {
                continue;
            }
            $name = trim((string) ($file['ORIGINAL_NAME'] ?? ''));
            if ($name === '') {
                $name = trim((string) ($file['FILE_NAME'] ?? ''));
            }
            $url = (string) ($file['SRC'] ?? '');
            if ($url === '') {
                $url = (string) \CFile::GetPath($fileId);
            }
            $stamp = (int) MakeTimeStamp((string) ($file['TIMESTAMP_X'] ?? ''));
            $documents[] = [
                'id' => $fileId,
                'name' => $name,
                'ext' => strtolower(pathinfo($name, PATHINFO_EXTENSION)),
                'sizeText' => (string) \CFile::FormatSize((int) ($file['FILE_SIZE'] ?? 0)),
                'date' => $stamp > 0 ? (string) FormatDate('d.m.Y', $stamp) : '',
                'url' => $url,
            ];
        }

        return $documents;
    }

    private static function fold(string $value): string
    {
        return str_replace('ё', 'е', mb_strtolower(trim($value)));
    }
}
