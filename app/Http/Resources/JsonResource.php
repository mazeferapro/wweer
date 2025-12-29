<?php

namespace App\Http\Resources;

use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Http\Resources\Json\JsonResource as BaseJsonResource;

abstract class JsonResource extends BaseJsonResource
{
    public static function collection($resource)
    {
        if ($resource instanceof Paginator)
            return new AnonymousResourceCollection($resource, static::class);

        return parent::collection($resource);
    }
}
