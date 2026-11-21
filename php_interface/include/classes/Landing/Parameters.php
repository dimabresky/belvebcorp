<?php

namespace Belveb\Landing;

final class Parameters
{
    /**
     * @param array<string, mixed> $schema
     * @return array<string, array<string, mixed>>
     */
    public static function template(array $schema): array
    {
        \Bitrix\Main\Localization\Loc::loadMessages(__FILE__);

        $packed = base64_encode(json_encode(
            ['data' => $schema],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
        ));

        return [
            'ITEMS' => [
                'NAME' => (string) GetMessage('BELVEB_LANDING_ITEMS'),
                'TYPE' => 'CUSTOM',
                'JS_FILE' => '/local/components/belveb/landing/settings/settings.js',
                'JS_EVENT' => 'showSettings',
                'JS_DATA' => json_encode([
                    'USE_DATA' => $packed,
                    'LABEL' => (string) GetMessage('BELVEB_LANDING_CONFIGURE'),
                    'SAVE' => (string) GetMessage('BELVEB_LANDING_SAVE'),
                    'HEAD' => (string) GetMessage('BELVEB_LANDING_HEAD'),
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                'DEFAULT' => '',
                'PARENT' => 'BASE',
            ],
        ];
    }
}
