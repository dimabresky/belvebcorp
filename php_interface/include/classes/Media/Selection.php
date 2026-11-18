<?php

namespace Belveb\Media;

/**
 * What the user asked to download: the whole album, or a list of photo ids (rows of the media table).
 */
final class Selection
{
    public const MAX_IDS = 5000;

    /**
     * @param list<int> $ids
     */
    private function __construct(public readonly bool $all, public readonly array $ids)
    {
    }

    /**
     * ids comes as a list or as one comma-separated string. The string form is what the page sends: a
     * thousand ids[] fields would not fit in PHP max_input_vars.
     *
     * @param array<string, mixed> $input request values: all = "Y" or ids = positive ints
     * @throws ZipException invalid
     */
    public static function fromInput(array $input): self
    {
        if (($input['all'] ?? '') === 'Y') {
            return new self(true, []);
        }

        $raw = $input['ids'] ?? null;
        if (is_string($raw) && strlen($raw) <= self::MAX_IDS * 20) {
            $raw = explode(',', $raw);
        }
        if (!is_array($raw) || $raw === [] || count($raw) > self::MAX_IDS) {
            throw new ZipException('invalid');
        }

        $ids = [];
        foreach ($raw as $value) {
            if (!is_int($value) && !(is_string($value) && ctype_digit($value) && strlen($value) <= 18)) {
                throw new ZipException('invalid');
            }
            $id = (int) $value;
            if ($id <= 0) {
                throw new ZipException('invalid');
            }
            $ids[$id] = $id;
        }

        return new self(false, array_values($ids));
    }
}
