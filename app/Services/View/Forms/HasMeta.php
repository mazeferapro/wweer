<?php

namespace App\Services\View\Forms;

trait HasMeta
{
    protected array $meta = [];

    protected function getMeta(string $key, $default = null)
    {
        return  $this->meta[$key] ?? $default;
    }

    protected function addMeta(string $key, $value)
    {
        $this->meta[$key] = $value;
        return $this;
    }

    public function setIcon(string $name, string $category = 'solid')
    {
        return $this->addMeta('icon', "fa-{$category} fa-{$name}");
    }
}
