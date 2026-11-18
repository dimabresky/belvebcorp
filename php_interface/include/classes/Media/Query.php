<?php

namespace Belveb\Media;

/**
 * Validated filter of the media list: ?q=&from=YYYY-MM-DD&to=YYYY-MM-DD&type=<key>&page=N.
 */
final class Query
{
    public const PAGE_SIZE = 9;
    public const SEARCH_MAX = 100;

    private const SEARCH_PATTERN = '/^[\p{L}\p{N}][\p{L}\p{N}\s\-.,«»"\'№()]*$/u';

    public function __construct(
        public readonly string $folder = '',
        public readonly string $search = '',
        public readonly string $from = '',
        public readonly string $to = '',
        public readonly string $type = '',
        public readonly int $page = 1
    ) {
    }

    /**
     * @param array<string, mixed> $input
     * @throws MediaException code `query` or `date`
     */
    public static function fromInput(array $input, string $folder = '', ?\DateTimeImmutable $today = null): self
    {
        $search = trim(self::scalar($input['q'] ?? ''));
        if ($search !== '' && (mb_strlen($search) > self::SEARCH_MAX || preg_match(self::SEARCH_PATTERN, $search) !== 1)) {
            throw new MediaException('query');
        }

        $from = self::scalar($input['from'] ?? '');
        $to = self::scalar($input['to'] ?? '');
        if ($from === '' && $to !== '') {
            $from = $to;
        }
        if ($to === '') {
            $to = $from;
        }
        if ($from !== '') {
            $limit = ($today ?? new \DateTimeImmutable('today'))->format('Y-m-d');
            if (!self::isDay($from) || !self::isDay($to) || $from > $to || $to > $limit) {
                throw new MediaException('date');
            }
        }

        $type = trim(self::scalar($input['type'] ?? ''));

        return new self($folder, $search, $from, $to, mb_substr($type, 0, 100), max(1, (int) self::scalar($input['page'] ?? 1)));
    }

    public function isFiltered(): bool
    {
        return $this->search !== '' || $this->from !== '' || $this->type !== '';
    }

    public function withPage(int $page): self
    {
        return new self($this->folder, $this->search, $this->from, $this->to, $this->type, max(1, $page));
    }

    /**
     * @return array{q: string, from: string, to: string, type: string, page: int}
     */
    public function toArray(): array
    {
        return ['q' => $this->search, 'from' => $this->from, 'to' => $this->to, 'type' => $this->type, 'page' => $this->page];
    }

    private static function scalar(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    private static function isDay(string $value): bool
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }
}
