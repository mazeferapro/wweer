<?php

namespace App\Services\View\Forms;

class FieldOption
{
    protected string $value;

    protected string $text;

    public function __construct(string $value, ?string $text = null)
    {
        $this->value = $value;

        $this->text = isset($text) ?
            $text : $value;
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function setText(string $text)
    {
        $this->text = $text;
        return $this;
    }

    public function toArray(): array
    {
        return [
            'value' => $this->value,
            'text' => $this->text,
        ];
    }
}
