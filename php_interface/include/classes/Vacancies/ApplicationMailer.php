<?php

namespace Belveb\Vacancies;

use Belveb\VacanciesInstaller;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Mail\Event;
use Bitrix\Main\Type\DateTime;

Loc::loadMessages(__FILE__);

final class ApplicationMailer
{
    /**
     * Queues the letter and stores the resulting mail status on the row.
     */
    public static function send(int $applicationId): string
    {
        $row = ApplicationTable::getById($applicationId)->fetch();
        if (!is_array($row)) {
            return ApplicationTable::MAIL_FAILED;
        }

        $email = self::responseEmail((int) ($row['VACANCY_ID'] ?? 0));
        if ($email === '') {
            self::store($applicationId, ApplicationTable::MAIL_SKIPPED);

            return ApplicationTable::MAIL_SKIPPED;
        }

        $resumeId = (int) ($row['RESUME_FILE_ID'] ?? 0);
        $vacancyId = (int) ($row['VACANCY_ID'] ?? 0);
        $fields = [
            'EMAIL_TO' => $email,
            'VACANCY_ID' => (string) $vacancyId,
            'VACANCY_NAME' => self::plain((string) ($row['SNAP_VACANCY_NAME'] ?? '')),
            'VACANCY_URL' => self::absolute(rtrim(Settings::publicUrl(), '/') . '/#vacancy-' . $vacancyId),
            'APPLICANT_NAME' => self::plain((string) ($row['SNAP_FULL_NAME'] ?? '')),
            'APPLICANT_PHONE' => self::plain((string) ($row['SNAP_PHONE'] ?? '')),
            'APPLICANT_EMAIL' => self::plain((string) ($row['SNAP_EMAIL'] ?? '')),
            'APPLICANT_POSITION' => self::plain((string) ($row['SNAP_POSITION'] ?? '')),
            'APPLICANT_DEPARTMENT' => self::plain((string) ($row['SNAP_DEPARTMENT'] ?? '')),
            'COMMENT' => self::comment((string) ($row['COMMENT'] ?? '')),
            'HAS_RESUME' => (string) Loc::getMessage($resumeId > 0
                ? 'BELVEB_VACANCIES_MAIL_RESUME_YES'
                : 'BELVEB_VACANCIES_MAIL_RESUME_NO'),
            'ADMIN_URL' => self::absolute(
                '/bitrix/admin/belveb_vacancies_application.php?id=' . $applicationId . '&lang=ru'
            ),
            'CREATED_AT' => self::created($row['CREATED_AT'] ?? null),
        ];

        $result = Event::send([
            'EVENT_NAME' => VacanciesInstaller::MAIL_EVENT,
            'LID' => self::siteId(),
            'C_FIELDS' => $fields,
            'FILE' => $resumeId > 0 ? [$resumeId] : [],
            'DUPLICATE' => 'N',
        ]);
        if (!$result->isSuccess()) {
            \AddMessage2Log(implode(' ', $result->getErrorMessages()), 'belveb.vacancies');
            self::store($applicationId, ApplicationTable::MAIL_FAILED);

            return ApplicationTable::MAIL_FAILED;
        }
        self::store($applicationId, ApplicationTable::MAIL_QUEUED);

        return ApplicationTable::MAIL_QUEUED;
    }

    public static function responseEmail(int $vacancyId): string
    {
        $row = VacancyCatalog::byId($vacancyId);
        $email = trim((string) ($row['responseEmail'] ?? ''));
        if ($email === '' || !check_email($email)) {
            return '';
        }

        return $email;
    }

    private static function store(int $id, string $status): void
    {
        ApplicationTable::update($id, ['MAIL_STATUS' => $status]);
    }

    private static function plain(string $value): string
    {
        $value = trim($value);

        return $value === '' ? AdminView::dash() : htmlspecialcharsbx($value);
    }

    private static function comment(string $value): string
    {
        $value = trim(str_replace(["\r\n", "\r"], "\n", $value));
        if ($value === '') {
            return AdminView::dash();
        }

        return nl2br(htmlspecialcharsbx($value));
    }

    private static function created(mixed $value): string
    {
        if ($value instanceof DateTime || $value instanceof \DateTimeInterface) {
            return $value->format('d.m.Y H:i');
        }

        return AdminView::dash();
    }

    private static function absolute(string $path): string
    {
        return htmlspecialcharsbx('https://' . self::host() . $path);
    }

    private static function host(): string
    {
        $name = trim((string) \COption::GetOptionString('main', 'server_name', ''));
        if ($name !== '') {
            return $name;
        }
        $by = 'sort';
        $order = 'asc';
        $site = \CSite::GetList($by, $order, ['ACTIVE' => 'Y'])->Fetch();
        $server = is_array($site) ? trim((string) ($site['SERVER_NAME'] ?? '')) : '';

        return $server !== '' ? $server : 'localhost';
    }

    private static function siteId(): string
    {
        $by = 'sort';
        $order = 'asc';
        $sites = \CSite::GetList($by, $order, ['ACTIVE' => 'Y']);
        $first = '';
        while ($site = $sites->Fetch()) {
            $lid = (string) ($site['LID'] ?? '');
            if ($lid === 's1') {
                return 's1';
            }
            if ($first === '' && $lid !== '') {
                $first = $lid;
            }
        }

        return $first !== '' ? $first : 's1';
    }
}
