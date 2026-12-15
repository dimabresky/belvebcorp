<?php

/**
 * Run: php tests/unit/JobInstructionTest.php
 */

namespace Bitrix\Main\Localization {
    if (!class_exists(Loc::class, false)) {
        class Loc
        {
            /**
             * @param array<string, string>|null $replace
             */
            public static function getMessage(string $code, ?array $replace = null): string
            {
                $messages = [
                    'BELVEB_PROFILE_INSTRUCTION_LINE_BY' => 'По инструкции #NAME#',
                    'BELVEB_PROFILE_INSTRUCTION_LINE_VERSION' => 'версия #VERSION#',
                    'BELVEB_PROFILE_INSTRUCTION_LINE_FROM' => 'от #DATE#',
                ];
                $text = $messages[$code] ?? '';
                if ($replace !== null) {
                    $text = strtr($text, $replace);
                }

                return $text;
            }
        }
    }
}

namespace {
    require_once __DIR__ . '/../../php_interface/include/classes/JobInstructionsIblockInstaller.php';
    require_once __DIR__ . '/../../php_interface/include/classes/RichText.php';
    require_once __DIR__ . '/../../php_interface/include/classes/JobInstruction.php';

    use Belveb\JobInstruction;
    use Belveb\JobInstructionsIblockInstaller;

    final class JobInstructionTest
    {
        private int $passed = 0;

        private int $failed = 0;

        /** @var list<string> */
        private array $failures = [];

        public function run(): int
        {
            echo "JobInstruction Unit Tests\n";
            echo str_repeat('=', 50) . "\n\n";

            $this->testLinkId();
            $this->testPreviewText();
            $this->testPropertyText();
            $this->testDate();
            $this->testPublicPath();
            $this->testSummaryAndDirectoryFields();
            $this->testProfileItemKeepsProfileShape();
            $this->testResolveAndSummariesSkipBitrixWithoutIds();
            $this->testAuthorizedViewerReadPolicy();
            $this->testProfileDelegates();

            echo "\n" . str_repeat('=', 50) . "\n";
            echo "Results: {$this->passed} passed, {$this->failed} failed\n";

            if ($this->failed > 0) {
                echo "\nFailures:\n";
                foreach ($this->failures as $failure) {
                    echo "  - {$failure}\n";
                }
            }

            return $this->failed > 0 ? 1 : 0;
        }

        private function assert(bool $condition, string $message): void
        {
            if ($condition) {
                $this->passed++;
                echo '.';

                return;
            }

            $this->failed++;
            $this->failures[] = $message;
            echo 'F';
        }

        private function testLinkId(): void
        {
            $this->assert(JobInstruction::linkId(null) === 0, 'null link is empty');
            $this->assert(JobInstruction::linkId('') === 0, 'blank link is empty');
            $this->assert(JobInstruction::linkId('0') === 0, 'zero link is empty');
            $this->assert(JobInstruction::linkId(-3) === 0, 'negative link is empty');
            $this->assert(JobInstruction::linkId('12') === 12, 'string id');
            $this->assert(JobInstruction::linkId(12) === 12, 'int id');
            $this->assert(JobInstruction::linkId('12abc') === 12, 'numeric prefix casts like the profile reader');
            $this->assert(JobInstruction::linkId(['0', '', '8']) === 8, 'first positive value in a list');
            $this->assert(JobInstruction::linkId([['0'], ['4']]) === 4, 'nested list');
            $this->assert(JobInstruction::linkId(['a' => '']) === 0, 'empty list is empty');
        }

        private function testPreviewText(): void
        {
            $this->assert(JobInstruction::previewText('') === '', 'empty preview');
            $this->assert(
                JobInstruction::previewText('<p class="x">Обязанности</p>') === 'Обязанности',
                'tags stripped'
            );
            $this->assert(
                JobInstruction::previewText('<b>A</b> &amp; <i>B</i>') === 'A & B',
                'entities decoded after tags are stripped'
            );
            $this->assert(
                JobInstruction::previewText("A<br>B<br/>C") === "A\nB\nC",
                'line breaks kept as newlines'
            );
            $this->assert(
                JobInstruction::previewText('<p>One</p><p>Two</p>') === "One\nTwo",
                'paragraphs become lines'
            );
            $this->assert(
                JobInstruction::previewText('<script>alert(1)</script>Текст') === 'Текст',
                'script body is not part of the preview'
            );
            $this->assert(
                JobInstruction::previewText('A&nbsp;B') === 'A B',
                'nbsp becomes a space'
            );
        }

        private function testPropertyText(): void
        {
            $code = JobInstructionsIblockInstaller::VERSION_CODE;
            $key = 'PROPERTY_' . $code . '_VALUE';
            $this->assert(JobInstruction::propertyText([$key => ' 3.2 '], $code) === '3.2', 'scalar property');
            $this->assert(
                JobInstruction::propertyText([$key => ['TEXT' => ' html ']], $code) === 'html',
                'TEXT property'
            );
            $this->assert(
                JobInstruction::propertyText([$key => ['VALUE' => 'raw']], $code) === 'raw',
                'VALUE property'
            );
            $this->assert(
                JobInstruction::propertyText([$key => ['z', 'w']], $code) === 'z',
                'first list value'
            );
            $this->assert(JobInstruction::propertyText([], $code) === '', 'missing property');
        }

        private function testDate(): void
        {
            $this->assert(JobInstruction::date('2024-05-01T00:00:00') === '01.05.2024', 'iso date');
            $this->assert(JobInstruction::date('01.06.2024 00:00:00') === '01.06.2024', 'site date');
            $this->assert(JobInstruction::date('май 2024') === 'май 2024', 'unknown date stays');
            $this->assert(JobInstruction::date('') === '', 'empty date');
        }

        private function testPublicPath(): void
        {
            $this->assert(JobInstruction::publicPath('/upload/a.pdf') === '/upload/a.pdf', 'plain path');
            $this->assert(JobInstruction::publicPath('') === '', 'empty path');
            $this->assert(JobInstruction::publicPath('../secret') === '', 'parent segment dropped');
            $this->assert(JobInstruction::publicPath("a\nb") === '', 'broken path dropped');
        }

        private function testSummaryAndDirectoryFields(): void
        {
            $row = $this->row();
            $summary = JobInstruction::summary($row);
            $this->assert($summary === [
                'name' => 'ДИ-ФД-047',
                'version' => '3.2',
                'preview' => 'Анонс',
            ], 'summary is name, version and plain preview');

            $fields = JobInstruction::directoryFields($summary);
            $this->assert($fields === [
                'instructionName' => 'ДИ-ФД-047',
                'instructionVersion' => '3.2',
                'instructionPreview' => 'Анонс',
            ], 'directory fields copy the summary');

            $this->assert(JobInstruction::summary(['NAME' => '   ', 'PREVIEW_TEXT' => '<b>x</b>']) === null, 'blank name is no summary');
            $this->assert(JobInstruction::summary(['NAME' => '']) === null, 'missing name is no summary');
            $empty = [
                'instructionName' => '',
                'instructionVersion' => '',
                'instructionPreview' => '',
            ];
            $this->assert(JobInstruction::directoryFields(null) === $empty, 'missing element is the stub');
            $this->assert(
                JobInstruction::directoryFields(['name' => '', 'version' => '1', 'preview' => 'text']) === $empty,
                'empty name is the stub'
            );
        }

        private function testProfileItemKeepsProfileShape(): void
        {
            $item = JobInstruction::profileItem($this->row());
            $this->assert($item['NAME'] === 'ДИ-ФД-047', 'profile name');
            $this->assert($item['TEXT'] === '<b>Анонс</b>', 'profile preview stays trimmed markup');
            $this->assert($item['HTML'] === '', 'empty detail text is not sanitized');
            $this->assert($item['VERSION'] === '3.2', 'profile version');
            $this->assert($item['APPROVED'] === '01.05.2024', 'profile approved date');
            $this->assert($item['APPROVED_BY'] === 'Д. О. Савицкий', 'profile approver');
            $this->assert($item['ACKNOWLEDGED'] === '01.06.2024', 'profile acknowledged date');
            $this->assert($item['FILE'] === '', 'no file id skips the file table');
            $this->assert(
                $item['META'] === 'По инструкции ДИ-ФД-047 · версия 3.2 от 01.05.2024',
                'profile meta line'
            );
        }

        private function testResolveAndSummariesSkipBitrixWithoutIds(): void
        {
            $this->assert(JobInstruction::resolve(null) === ['missing' => false, 'item' => null], 'unset link is not missing');
            $this->assert(JobInstruction::resolve(0) === ['missing' => false, 'item' => null], 'zero link is not missing');
            $this->assert(JobInstruction::resolve('') === ['missing' => false, 'item' => null], 'blank link is not missing');
            $this->assert(JobInstruction::summaries([]) === [], 'empty batch does not query');
            $this->assert(JobInstruction::summaries([0, -1, '0']) === [], 'non-positive batch does not query');
            $this->assert(JobInstruction::filePayload(null) === null, 'no file for unset link');
            $this->assert(JobInstruction::filePayload(0) === null, 'no file for zero link');
        }

        private function testAuthorizedViewerReadPolicy(): void
        {
            $GLOBALS['USER'] = new class {
                public function IsAuthorized(): bool
                {
                    return true;
                }
            };
            $this->assert(JobInstruction::authorizedViewerMayRead(), 'signed-in viewer may bypass iblock R');

            $GLOBALS['USER'] = new class {
                public function IsAuthorized(): bool
                {
                    return false;
                }
            };
            $this->assert(!JobInstruction::authorizedViewerMayRead(), 'guest keeps iblock permission checks');

            unset($GLOBALS['USER']);

            $source = (string) file_get_contents(__DIR__ . '/../../php_interface/include/classes/JobInstruction.php');
            $this->assert(
                str_contains($source, 'iblockPermissionsFlag'),
                'element queries use shared permissions flag'
            );
            $this->assert(
                substr_count($source, "self::iblockPermissionsFlag()") >= 3,
                'resolve, summaries and filePayload honor the flag'
            );
            $this->assert(
                str_contains(
                    (string) file_get_contents(__DIR__ . '/../../components/belveb/profile.header/class.php'),
                    'instructionDownloadAction'
                ),
                'profile still serves PDF through secured download action'
            );
        }

        private function testProfileDelegates(): void
        {
            $source = (string) file_get_contents(__DIR__ . '/../../components/belveb/profile.header/class.php');
            $this->assert(str_contains($source, 'JobInstruction::resolve('), 'profile calls the shared reader');
            $this->assert(!str_contains($source, 'function instructionId'), 'id parsing is not copied in the profile');
            $this->assert(!str_contains($source, 'CIBlockElement::GetList'), 'profile does not query instructions itself');

            $directory = (string) file_get_contents(__DIR__ . '/../../components/belveb/employers.directory/class.php');
            $this->assert(str_contains($directory, "'UF_JOB_INSTRUCTION'"), 'directory selects the link field');
            $this->assert(str_contains($directory, 'JobInstruction::summaries('), 'directory loads instructions in one call');
            $this->assert(!str_contains($directory, 'CIBlockElement::GetList'), 'directory does not query per row');
        }

        /**
         * @return array<string, mixed>
         */
        private function row(): array
        {
            $version = 'PROPERTY_' . JobInstructionsIblockInstaller::VERSION_CODE . '_VALUE';
            $approved = 'PROPERTY_' . JobInstructionsIblockInstaller::APPROVED_DATE_CODE . '_VALUE';
            $approvedBy = 'PROPERTY_' . JobInstructionsIblockInstaller::APPROVED_BY_CODE . '_VALUE';
            $acknowledged = 'PROPERTY_' . JobInstructionsIblockInstaller::ACKNOWLEDGED_DATE_CODE . '_VALUE';

            return [
                'NAME' => '  ДИ-ФД-047  ',
                'PREVIEW_TEXT' => '  <b>Анонс</b>  ',
                'DETAIL_TEXT' => '',
                $version => '3.2',
                $approved => '2024-05-01',
                $approvedBy => 'Д. О. Савицкий',
                $acknowledged => '01.06.2024 extra',
            ];
        }
    }

    exit((new JobInstructionTest())->run());
}
