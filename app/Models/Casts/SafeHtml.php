<?php

namespace App\Models\Casts;

use App\Services\HtmlTransformer;
use DOMException;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;

class SafeHtml implements CastsAttributes
{
    /**
     * @param \Illuminate\Database\Eloquent\Model $model
     */
    public function get($model, string $key, $value, array $attributes): ?string
    {
        if (!isset($value))
            return null;

        try {
            return HtmlTransformer::filter($value);
        } catch (DOMException $exception) {
            return null;
        }
    }

    /**
     * @param \Illuminate\Database\Eloquent\Model $model
     */
    public function set($model, string $key, $value, array $attributes): ?string
    {
        return $value;
    }
}
