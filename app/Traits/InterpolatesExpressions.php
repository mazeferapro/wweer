<?php

namespace App\Traits;

use App\Models\BaseModel;

trait InterpolatesExpressions
{
    /**
     * Interpolates attributes from the given model into the the given string based on expressions within the string.
     */
    protected static function interpolateAttributeExpressions(string $string, BaseModel $model, ?callable $replacementCallback = null)
    {
        preg_match_all('({(.*?)})', $string, $expressions);

        foreach ($expressions[1] as $expression) {
            $attribute = $model;

            foreach (array_map('trim', explode('.', $expression)) as $subAttribute)
                $attribute = $attribute->$subAttribute ?? '';

            $replacement = is_callable($replacementCallback) ?
                $replacementCallback($attribute) :
                $attribute;

            $string = str_replace("{{$expression}}", $replacement, $string);
        }

        return $string;
    }
}
