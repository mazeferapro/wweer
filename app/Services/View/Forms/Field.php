<?php

namespace App\Services\View\Forms;

use Exception;

class Field
{
    use HasMeta;

    protected const WIDTH_BREAKPOINTS = ['xs', 'sm', 'md', 'lg', 'xl', 'xxl'];

    protected string $name;

    protected string $type = 'text';

    /** @var FieldOption[] */
    protected array $options;

    protected bool $disabled = false;

    protected ?string $defaultValue = null;

    public function __construct(string $name)
    {
        $this->name = $name;

        $this->setLabel($name);
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setType($type)
    {
        $this->type = $type;
        return $this;
    }

    /**
     * Adds a value option for this input.
     *
     * Must be used with the type "select".
     *
     * @param string|FieldOption $value
     * @return static
     */
    public function addOption($value, ?string $text = null)
    {
        if ($value instanceof FieldOption)
            $this->options[] = $value;
        else if (is_string($value))
            $this->options[] = new FieldOption($value, $text);

        if (!isset($this->value) && !empty($this->options))
            $this->setDefault($this->options[0]->getValue());

        return $this;
    }

    public function setDisabled(bool $disabled = true)
    {
        $this->disabled = $disabled;
        return $this;
    }

    public function setDefault(?string $value)
    {
        $this->defaultValue = $value;
        return $this;
    }

    public function setLabel(string $label)
    {
        return $this->addMeta('label', $label);
    }

    public function setPlaceholder(string $placeholder)
    {
        return $this->addMeta('placeholder', $placeholder);
    }

    public function setTooltip(string $tooltip)
    {
        return $this->addMeta('tooltip', $tooltip);
    }

    /**
     * Sets the column span of the field
     * at the given viewport size breakpoint
     * of the responsive column system.
     */
    public function setWidth(int $columns, ?string $breakpoint = null)
    {
        if (!in_array($breakpoint, static::WIDTH_BREAKPOINTS))
            $breakpoint = 'xs';

        if ($columns < 1 || $columns > 12)
            throw new Exception('Column span must be between 1 and 12.');

        $sizes = $this->getMeta($key = 'width', []);
        $sizes[$breakpoint] = $columns;

        return $this->addMeta($key, $sizes);
    }

    public function toArray(): array
    {
        return [
            'type' => $this->type,
            'options' => $this->type === 'select' ? array_map(
                static fn ($option) => $option->toArray(),
                $this->options
            ) : null,
            'disabled' => $this->disabled,
            'value' => $this->defaultValue,
            'meta' => $this->meta,
        ];
    }
}
