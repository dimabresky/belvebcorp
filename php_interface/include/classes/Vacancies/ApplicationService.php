<?php

namespace Belveb\Vacancies;

use Belveb\People\Employees;
use Belveb\VacanciesInstaller;
use Bitrix\Main\Application;
use Bitrix\Main\Event;
use Bitrix\Main\Type\DateTime;
use Bitrix\Main\UserTable;

final class ApplicationService
{
    public const DAILY_MAX = 20;

    public const EVENT_APPLIED = 'OnBelvebVacancyApplied';

    private const NOTE_MAX = 2000;

    /** Returns the new application id. */
    public static function submit(ApplicationInput $input): int
    {
        if (!VacanciesInstaller::tableReady() || Iblocks::vacanciesId() === null) {
            throw new VacanciesException('storage_not_ready');
        }
        if (!self::employee($input->userId)) {
            throw new VacanciesException('not_employee');
        }
        if (!VacancyCatalog::isPublished($input->vacancyId)) {
            throw new VacanciesException('vacancy_closed');
        }
        $vacancy = VacancyCatalog::byId($input->vacancyId);
        if (!is_array($vacancy)) {
            throw new VacanciesException('vacancy_closed');
        }
        if ($input->consent !== true) {
            throw new VacanciesException('consent_required');
        }
        $comment = str_replace(["\r\n", "\r"], "\n", trim($input->comment));
        if (mb_strlen($comment) > ApplicationTable::COMMENT_MAX) {
            throw new VacanciesException('comment_too_long');
        }
        if (self::hasApplied($input->userId, $input->vacancyId)) {
            throw new VacanciesException('already_applied');
        }
        if (self::todayCount($input->userId) >= self::DAILY_MAX) {
            throw new VacanciesException('too_many');
        }
        if ($input->resume !== null) {
            Files::checkResume($input->resume);
        }

        $snapshot = Applicant::snapshot($input->userId);
        $name = trim((string) ($vacancy['name'] ?? ''));
        if (mb_strlen($name) > 255) {
            $name = mb_substr($name, 0, 255);
        }
        $responsible = (int) ($vacancy['responsibleId'] ?? 0);
        $fields = array_merge($snapshot, [
            'VACANCY_ID' => $input->vacancyId,
            'USER_ID' => $input->userId,
            'RESPONSIBLE_ID' => $responsible > 0 ? $responsible : null,
            'STATUS' => ApplicationTable::STATUS_NEW,
            'SNAP_VACANCY_NAME' => $name !== '' ? $name : (string) $input->vacancyId,
            'COMMENT' => $comment,
            'CONSENT_AT' => new DateTime(),
            'CONSENT_VERSION' => ApplicationTable::CONSENT_VERSION,
            'MAIL_STATUS' => ApplicationTable::MAIL_PENDING,
            'CREATED_AT' => new DateTime(),
        ]);
        $id = self::writeRow($fields, $input->resume);

        $mail = ApplicationTable::MAIL_FAILED;
        try {
            $mail = ApplicationMailer::send($id);
        } catch (\Throwable $exception) {
            \AddMessage2Log($exception->getMessage(), 'belveb.vacancies');
            ApplicationTable::update($id, ['MAIL_STATUS' => ApplicationTable::MAIL_FAILED]);
        }
        AdminLog::add('BELVEB_VACANCIES_APPLY', $id, [
            'vacancyId' => $input->vacancyId,
            'userId' => $input->userId,
            'mail' => $mail,
        ]);
        try {
            (new Event('', self::EVENT_APPLIED, [
                'ID' => $id,
                'VACANCY_ID' => $input->vacancyId,
                'USER_ID' => $input->userId,
            ]))->send();
        } catch (\Throwable $exception) {
            \AddMessage2Log($exception->getMessage(), 'belveb.vacancies');
        }

        return $id;
    }

    public static function hasApplied(int $userId, int $vacancyId): bool
    {
        if ($userId < 1 || $vacancyId < 1) {
            return false;
        }
        $row = ApplicationTable::getList([
            'filter' => ['=USER_ID' => $userId, '=VACANCY_ID' => $vacancyId],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();

        return is_array($row);
    }

    /**
     * @param list<int> $vacancyIds
     * @return list<int>
     */
    public static function appliedIds(int $userId, array $vacancyIds): array
    {
        $ids = [];
        foreach ($vacancyIds as $vacancyId) {
            $id = (int) $vacancyId;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }
        if ($userId < 1 || $ids === []) {
            return [];
        }
        $rows = ApplicationTable::getList([
            'filter' => ['=USER_ID' => $userId, '@VACANCY_ID' => array_values($ids)],
            'select' => ['VACANCY_ID'],
        ]);
        $applied = [];
        while ($row = $rows->fetch()) {
            $applied[] = (int) ($row['VACANCY_ID'] ?? 0);
        }

        return $applied;
    }

    public static function setStatus(int $id, string $status, int $actorId): void
    {
        $row = self::rowInScope($id, $actorId);
        $current = (string) ($row['STATUS'] ?? '');
        $allowed = ApplicationTable::TRANSITIONS[$current] ?? [];
        if (!in_array($status, $allowed, true)) {
            throw new VacanciesException('bad_transition');
        }
        self::transact(static function () use ($id, $status, $actorId): void {
            $result = ApplicationTable::update($id, [
                'STATUS' => $status,
                'UPDATED_AT' => new DateTime(),
                'UPDATED_BY' => $actorId,
            ]);
            if (!$result->isSuccess()) {
                throw new \RuntimeException(implode(' ', $result->getErrorMessages()));
            }
        });
        AdminLog::add('BELVEB_VACANCIES_STATUS', $id, [
            'vacancyId' => (int) ($row['VACANCY_ID'] ?? 0),
            'userId' => (int) ($row['USER_ID'] ?? 0),
            'from' => $current,
            'to' => $status,
        ]);
    }

    /** First opening of a new application. A later call does nothing. */
    public static function markViewed(int $id, int $actorId): void
    {
        $row = self::rowInScope($id, $actorId);
        if ((string) ($row['STATUS'] ?? '') !== ApplicationTable::STATUS_NEW) {
            return;
        }
        $result = ApplicationTable::update($id, [
            'STATUS' => ApplicationTable::STATUS_VIEWED,
            'VIEWED_AT' => new DateTime(),
            'UPDATED_AT' => new DateTime(),
            'UPDATED_BY' => $actorId,
        ]);
        if (!$result->isSuccess()) {
            throw new VacanciesException('save_failed');
        }
    }

    public static function setNote(int $id, string $note, int $actorId): void
    {
        $row = self::rowInScope($id, $actorId);
        $note = self::note($note);
        self::transact(static function () use ($id, $note, $actorId): void {
            $result = ApplicationTable::update($id, [
                'HR_NOTE' => $note,
                'UPDATED_AT' => new DateTime(),
                'UPDATED_BY' => $actorId,
            ]);
            if (!$result->isSuccess()) {
                throw new \RuntimeException(implode(' ', $result->getErrorMessages()));
            }
        });
        AdminLog::add('BELVEB_VACANCIES_NOTE', $id, [
            'vacancyId' => (int) ($row['VACANCY_ID'] ?? 0),
            'userId' => (int) ($row['USER_ID'] ?? 0),
        ]);
    }

    /** Status and HR note, one transaction. */
    public static function save(int $id, string $status, string $note, int $actorId): void
    {
        $row = self::rowInScope($id, $actorId);
        $note = self::note($note);
        $current = (string) ($row['STATUS'] ?? '');
        $status = trim($status);
        if ($status !== $current) {
            $allowed = ApplicationTable::TRANSITIONS[$current] ?? [];
            if (!in_array($status, $allowed, true)) {
                throw new VacanciesException('bad_transition');
            }
        }
        self::transact(static function () use ($id, $status, $current, $note, $actorId): void {
            $fields = [
                'HR_NOTE' => $note,
                'UPDATED_AT' => new DateTime(),
                'UPDATED_BY' => $actorId,
            ];
            if ($status !== $current) {
                $fields['STATUS'] = $status;
            }
            $result = ApplicationTable::update($id, $fields);
            if (!$result->isSuccess()) {
                throw new \RuntimeException(implode(' ', $result->getErrorMessages()));
            }
        });
        if ($status !== $current) {
            AdminLog::add('BELVEB_VACANCIES_STATUS', $id, [
                'vacancyId' => (int) ($row['VACANCY_ID'] ?? 0),
                'userId' => (int) ($row['USER_ID'] ?? 0),
                'from' => $current,
                'to' => $status,
            ]);
        }
        if ((string) ($row['HR_NOTE'] ?? '') !== $note) {
            AdminLog::add('BELVEB_VACANCIES_NOTE', $id, [
                'vacancyId' => (int) ($row['VACANCY_ID'] ?? 0),
                'userId' => (int) ($row['USER_ID'] ?? 0),
            ]);
        }
    }

    public static function delete(int $id, int $actorId): void
    {
        if (!Access::canDelete($actorId)) {
            throw new VacanciesException('access_denied');
        }
        $row = self::rowInScope($id, $actorId);
        $fileId = (int) ($row['RESUME_FILE_ID'] ?? 0);
        self::transact(static function () use ($id): void {
            $result = ApplicationTable::delete($id);
            if (!$result->isSuccess()) {
                throw new \RuntimeException(implode(' ', $result->getErrorMessages()));
            }
        });
        Files::delete($fileId > 0 ? $fileId : null);
        $created = $row['CREATED_AT'] ?? null;
        AdminLog::add('BELVEB_VACANCIES_DELETE', $id, [
            'vacancyId' => (int) ($row['VACANCY_ID'] ?? 0),
            'userId' => (int) ($row['USER_ID'] ?? 0),
            'name' => (string) ($row['SNAP_FULL_NAME'] ?? ''),
            'vacancy' => (string) ($row['SNAP_VACANCY_NAME'] ?? ''),
            'date' => $created instanceof \DateTimeInterface ? $created->format('d.m.Y H:i') : '',
        ]);
    }

    public static function resendMail(int $id, int $actorId): void
    {
        $row = self::rowInScope($id, $actorId);
        $status = (string) ($row['MAIL_STATUS'] ?? '');
        if (!in_array($status, [ApplicationTable::MAIL_FAILED, ApplicationTable::MAIL_SKIPPED], true)) {
            throw new VacanciesException('mail_not_resendable');
        }
        $mail = ApplicationMailer::send($id);
        AdminLog::add('BELVEB_VACANCIES_MAIL', $id, [
            'vacancyId' => (int) ($row['VACANCY_ID'] ?? 0),
            'userId' => (int) ($row['USER_ID'] ?? 0),
            'mail' => $mail,
        ]);
    }

    /**
     * @param array<string, mixed> $fields
     * @param array<string, mixed>|null $resume
     */
    private static function writeRow(array $fields, ?array $resume): int
    {
        $connection = Application::getConnection();
        $helper = $connection->getSqlHelper();
        $lock = 'belveb_vacancy_apply_' . (int) ($fields['USER_ID'] ?? 0);
        $lockSql = "'" . $helper->forSql($lock) . "'";
        $locked = false;
        $fileId = 0;
        $path = '';
        $connection->startTransaction();
        try {
            $got = $connection->queryScalar('SELECT GET_LOCK(' . $lockSql . ', 10)');
            $locked = (int) $got === 1;
            if (!$locked) {
                throw new VacanciesException('too_many');
            }
            if (self::todayCount((int) $fields['USER_ID']) >= self::DAILY_MAX) {
                throw new VacanciesException('too_many');
            }
            if ($resume !== null) {
                $fileId = Files::saveResume($resume);
                $fields['RESUME_FILE_ID'] = $fileId;
                $path = self::absolutePath($fileId);
            }
            $result = ApplicationTable::add($fields);
            if (!$result->isSuccess()) {
                $errors = implode(' ', $result->getErrorMessages());
                if (self::isDuplicate(new \RuntimeException($errors))) {
                    throw new VacanciesException('already_applied');
                }
                throw new \RuntimeException($errors);
            }
            $connection->commitTransaction();

            return (int) $result->getId();
        } catch (\Throwable $exception) {
            try {
                $connection->rollbackTransaction();
            } catch (\Throwable) {
            }
            self::dropFile($fileId, $path);
            if ($exception instanceof VacanciesException) {
                throw $exception;
            }
            if (self::isDuplicate($exception)) {
                throw new VacanciesException('already_applied');
            }
            \AddMessage2Log($exception->getMessage(), 'belveb.vacancies');
            throw new VacanciesException('save_failed');
        } finally {
            if ($locked) {
                $connection->queryExecute('SELECT RELEASE_LOCK(' . $lockSql . ')');
            }
        }
    }

    private static function transact(callable $work): void
    {
        $connection = Application::getConnection();
        $connection->startTransaction();
        try {
            $work();
            $connection->commitTransaction();
        } catch (\Throwable $exception) {
            try {
                $connection->rollbackTransaction();
            } catch (\Throwable) {
            }
            if ($exception instanceof VacanciesException) {
                throw $exception;
            }
            \AddMessage2Log($exception->getMessage(), 'belveb.vacancies');
            throw new VacanciesException('save_failed');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private static function rowInScope(int $id, int $actorId): array
    {
        if (!Access::canManage($actorId)) {
            throw new VacanciesException('access_denied');
        }
        $filter = ['=ID' => $id];
        $scope = Access::scopeUserId($actorId);
        if ($scope !== null) {
            $filter['=RESPONSIBLE_ID'] = $scope;
        }
        $row = ApplicationTable::getList([
            'filter' => $filter,
            'limit' => 1,
        ])->fetch();
        if (!is_array($row)) {
            throw new VacanciesException('not_found');
        }

        return $row;
    }

    private static function employee(int $userId): bool
    {
        if ($userId < 1) {
            return false;
        }
        $row = UserTable::getList([
            'filter' => array_merge(Employees::baseFilter(), ['=ID' => $userId]),
            'select' => ['ID'],
            'limit' => 1,
            'data_doubling' => false,
        ])->fetch();

        return is_array($row);
    }

    private static function todayCount(int $userId): int
    {
        return (int) ApplicationTable::getCount([
            '=USER_ID' => $userId,
            '>=CREATED_AT' => new DateTime(date('Y-m-d') . ' 00:00:00', 'Y-m-d H:i:s'),
        ]);
    }

    private static function note(string $note): string
    {
        $note = str_replace(["\r\n", "\r"], "\n", trim($note));
        if (mb_strlen($note) > self::NOTE_MAX) {
            throw new VacanciesException('note_too_long');
        }

        return $note;
    }

    private static function isDuplicate(\Throwable $exception): bool
    {
        $text = $exception->getMessage();
        $previous = $exception->getPrevious();
        if ($previous instanceof \Throwable) {
            $text .= ' ' . $previous->getMessage();
        }

        return str_contains($text, 'Duplicate')
            || str_contains($text, '1062')
            || str_contains($text, 'ux_belveb_vacancy_app_once');
    }

    private static function absolutePath(int $fileId): string
    {
        $row = \CFile::GetFileArray($fileId);
        if (!is_array($row)) {
            return '';
        }
        $src = (string) ($row['SRC'] ?? '');
        $root = rtrim((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
        if ($src === '' || $root === '') {
            return '';
        }

        return $root . '/' . ltrim($src, '/');
    }

    private static function dropFile(int $fileId, string $path): void
    {
        if ($fileId > 0) {
            Files::delete($fileId);
        }
        if ($path !== '' && is_file($path)) {
            unlink($path);
        }
    }
}
