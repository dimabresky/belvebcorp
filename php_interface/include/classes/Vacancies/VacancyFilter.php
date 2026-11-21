<?php

namespace Belveb\Vacancies;

use Bitrix\Main\HttpRequest;

/**
 * URL filter for the public vacancies list. Unknown values fall back to defaults.
 */
final class VacancyFilter
{
    public const TAB_DEFAULT = Iblocks::SECTION_CENTRAL;

    public const SORT_NEW = 'new';

    public const SORT_OLD = 'old';

    public const SORT_NAME = 'name';

    /** @var list<string> */
    public const SORTS = [self::SORT_NEW, self::SORT_OLD, self::SORT_NAME];

    public const QUERY_MAX = 100;

    /**
     * @param string $tab central|service
     * @param string $sort new|old|name
     */
    public function __construct(
        public readonly string $tab,
        public readonly string $q,
        public readonly string $city,
        public readonly int $departmentId,
        public readonly string $sort,
        public readonly bool $managerial,
        public readonly int $page,
    ) {
    }

    public static function fromRequest(HttpRequest|array $source): self
    {
        $tab = self::scalar($source, 'tab');
        if (!in_array($tab, Iblocks::SECTIONS, true)) {
            $tab = self::TAB_DEFAULT;
        }
        $q = self::collapse(self::scalar($source, 'q'));
        if (mb_strlen($q) > self::QUERY_MAX) {
            $q = mb_substr($q, 0, self::QUERY_MAX);
        }
        if (mb_strlen($q) < 2) {
            $q = '';
        }
        $city = self::collapse(self::scalar($source, 'city'));
        if (mb_strlen($city) > self::QUERY_MAX) {
            $city = mb_substr($city, 0, self::QUERY_MAX);
        }
        $departmentId = max(0, (int) self::raw($source, 'dept'));
        $sort = self::scalar($source, 'sort');
        if (!in_array($sort, self::SORTS, true)) {
            $sort = self::SORT_NEW;
        }
        $manager = self::raw($source, 'manager');
        $page = (int) self::raw($source, 'page');

        return new self(
            $tab,
            $q,
            $city,
            $departmentId,
            $sort,
            (string) $manager === '1' || $manager === 1 || $manager === true,
            $page < 1 ? 1 : $page,
        );
    }

    /**
     * Query params without defaults (tab=central, sort=new, page=1).
     *
     * @return array<string, string>
     */
    public function toQuery(): array
    {
        $query = [];
        if ($this->tab !== self::TAB_DEFAULT) {
            $query['tab'] = $this->tab;
        }
        if ($this->q !== '') {
            $query['q'] = $this->q;
        }
        if ($this->city !== '') {
            $query['city'] = $this->city;
        }
        if ($this->departmentId > 0) {
            $query['dept'] = (string) $this->departmentId;
        }
        if ($this->sort !== self::SORT_NEW) {
            $query['sort'] = $this->sort;
        }
        if ($this->managerial) {
            $query['manager'] = '1';
        }
        if ($this->page > 1) {
            $query['page'] = (string) $this->page;
        }

        return $query;
    }

    public function withPage(int $page): self
    {
        return new self(
            $this->tab,
            $this->q,
            $this->city,
            $this->departmentId,
            $this->sort,
            $this->managerial,
            $page < 1 ? 1 : $page,
        );
    }

    public function hasExtraFilters(): bool
    {
        return $this->q !== '' || $this->city !== '' || $this->departmentId > 0 || $this->managerial;
    }

    private static function collapse(string $value): string
    {
        $collapsed = preg_replace('/\s+/u', ' ', trim($value));

        return is_string($collapsed) ? $collapsed : trim($value);
    }

    private static function scalar(HttpRequest|array $source, string $key): string
    {
        $value = self::raw($source, $key);

        return is_scalar($value) ? trim((string) $value) : '';
    }

    private static function raw(HttpRequest|array $source, string $key): mixed
    {
        if (is_array($source)) {
            return $source[$key] ?? '';
        }

        return $source[$key] ?? '';
    }
}
