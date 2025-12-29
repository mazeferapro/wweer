<?php

namespace App\Services\View\Forms\Vue;

class WrapperComponent
{
    protected string $name;

    protected string $fieldValuesProp = 'value';

    protected array $props = [];

    public function __construct(string $name)
    {
        $this->name = $name;
    }

    /**
     * Sets the name of the prop using which the
     * field values are passed to this component.
     */
    public function setFieldValuesProp(string $name)
    {
        $this->fieldValuesProp = $name;
        return $this;
    }

    /**
     * Sets additional props for this component.
     *
     * @param array $props A key-value array of props.
     */
    public function setProps(array $props)
    {
        $this->props = $props;
        return $this;
    }

    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'fieldValuesProp' => $this->fieldValuesProp,
            'props' => $this->props,
        ];
    }
}
