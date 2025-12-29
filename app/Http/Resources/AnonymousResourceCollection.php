<?php

namespace App\Http\Resources;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection as BaseAnonymousResourceCollection;

class AnonymousResourceCollection extends BaseAnonymousResourceCollection
{
    public function toArray($request): array
    {
        $data = [
            'data' => $this->collection,
        ];

        if ($this->resource instanceof LengthAwarePaginator)
            $data['pagination'] = static::paginationData($this->resource);

        return $data;
    }

    protected static function paginationData(LengthAwarePaginator $paginator): array
    {
        return [
            'current' => (int) $paginator->currentPage(),
            'last' => (int) $paginator->lastPage(),
            'size' => (int) $paginator->perPage(),
            'total' => (int) $paginator->total(),
        ];
    }
}
