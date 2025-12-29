<?php

namespace App\Services\View\Forms;

class Section
{
    use HasMeta;

    private string $identifier;

    /** @var Field[] */
    private array $fields = [];

    public function __construct(string $identifier)
    {
        $this->identifier = $identifier;
    }

    public function getIdentifier(): string
    {
        return $this->identifier;
    }

    public function addField(Field $field)
    {
        $this->fields[$field->getName()] = $field;
        return $this;
    }

    public function setTitle(string $title)
    {
        return $this->addMeta('title', $title);
    }

    public function toArray(): array
    {
        return [
            'fields' => array_map(
                static fn ($field) => $field->toArray(),
                $this->fields
            ),
            'meta' => $this->meta,
        ];
    }
}
