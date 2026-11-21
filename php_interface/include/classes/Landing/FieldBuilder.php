<?php

namespace Belveb\Landing;

final class FieldBuilder
{
    public const OBJECT = 'object_field';

    public const SIMPLE = 'simple_field';

    public const STRING = 'str';

    public const TEXTAREA = 'text';

    public const BOOLEAN = 'true_false';

    public const HTML = 'html';

    public const FILE = 'file';

    private string $name = '';

    private bool $multiple = false;

    private string $code = '';

    private string $type = self::SIMPLE;

    private string $typeValue = self::STRING;

    /** @var list<self> */
    private array $children = [];

    public function setName(string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function setMultiple(): self
    {
        $this->multiple = true;

        return $this;
    }

    public function setCode(string $code): self
    {
        $this->code = $code;

        return $this;
    }

    public function setType(string $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function setTypeValue(string $typeValue): self
    {
        $this->typeValue = $typeValue;

        return $this;
    }

    public function addChild(self $child): self
    {
        $this->children[] = $child;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function makeSettings(): array
    {
        $result = [
            'name' => $this->name,
            'code' => $this->code,
            'type' => $this->type,
            'multiple' => $this->multiple,
        ];
        if ($this->type === self::OBJECT) {
            $result['childs'] = [];
            foreach ($this->children as $child) {
                $result['childs'][] = $child->makeSettings();
            }

            return $result;
        }

        $result['type_value'] = $this->typeValue;

        return $result;
    }
}
