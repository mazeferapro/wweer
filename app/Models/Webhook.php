<?php

namespace App\Models;

use App\Services\ClassFinder;

class Webhook extends Model
{
    public $timestamps = false;

    protected $fillable = ['name', 'model', 'event', 'condition', 'url', 'headers', 'body', 'enabled', 'order'];

    public function getHeadersAttribute($value)
    {
        return $value ? explode('~', $value) : [];
    }

    public function setHeadersAttribute($value)
    {
        $this->attributes['headers'] = $value ? implode('~', $value) : null;
    }

    /**
     * Returns an instance of the associated model, if found.
     */
    public function getModelInstance(): ?BaseModel
    {
        $modelClass = current(array_filter(
            ClassFinder::getModelClasses(),
            fn ($fqcn) => substr($fqcn, strrpos($fqcn, '\\') + 1) === $this->model
        ));

        if (!class_exists((string) $modelClass))
            return null;

        return new $modelClass;
    }
}
