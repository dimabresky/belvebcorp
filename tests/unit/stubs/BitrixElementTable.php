<?php

namespace Bitrix\Iblock {
    class ElementTable
    {
        public static function getList(array $params)
        {
            return new ElementResult($params);
        }
    }

    class ElementResult
    {
        private array $params;

        public function __construct(array $params)
        {
            $this->params = $params;
        }

        public function fetchAll(): array
        {
            return \MockElementTable::fetchData($this->params);
        }
    }
}

namespace {
    class MockElementTable
    {
        private static array $data = [];

        public static function setData(array $data): void
        {
            self::$data = $data;
        }

        public static function fetchData(array $params): array
        {
            $filter = $params['filter'] ?? [];
            $result = self::$data;

            if (isset($filter['=IBLOCK_ID'])) {
                $result = array_filter($result, function ($row) use ($filter) {
                    return true;
                });
            }

            if (isset($filter['=ACTIVE'])) {
                $result = array_filter($result, function ($row) use ($filter) {
                    return ($row['ACTIVE'] ?? 'Y') === $filter['=ACTIVE'];
                });
            }

            if (isset($filter['=NAME'])) {
                $result = array_filter($result, function ($row) use ($filter) {
                    return ($row['NAME'] ?? '') === $filter['=NAME'];
                });
            }

            if (isset($filter['=XML_ID'])) {
                $result = array_filter($result, function ($row) use ($filter) {
                    return ($row['XML_ID'] ?? '') === $filter['=XML_ID'];
                });
            }

            return array_values($result);
        }
    }
}
