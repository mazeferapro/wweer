<?php

namespace App\Services\View\Forms\Vue;

use App\Services\View\Forms\Builder as FormBuilder;

/**
 * A form builder for use with Vue.js.
 */
class Builder extends FormBuilder
{
    protected WrapperComponent $wrapper;

    public static function component(string $name): WrapperComponent
    {
        return new WrapperComponent($name);
    }

    /**
     * Sets the Vue component to wrap the generated form fields with.
     */
    public function setWrapper(WrapperComponent $wrapper)
    {
        $this->wrapper = $wrapper;
        return $this;
    }

    /**
     * Returns an array of props for the form generator Vue component.
     */
    public function toGeneratorProps(): array
    {
        $props = $this->toArray();

        if (isset($this->wrapper))
            $props['wrapper'] = $this->wrapper->toArray();

        return $props;
    }
}
