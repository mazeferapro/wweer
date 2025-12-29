<?php

namespace App\Controllers\Traits;

use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Builder;
use Slim\Http\ServerRequest;

trait PaginatesQueries
{
    protected static string $PAGE_ARRAY_PARAMETER_NAME = 'page';
    protected static string $PAGE_NUMBER_KEY = 'number';
    protected static string $PAGE_SIZE_KEY = 'size';

    protected static int $PAGE_SIZE_DEFAULT = 10;
    protected static int $PAGE_SIZE_MAX = 50;

    protected function paginate(Builder $builder, ServerRequest $request): Paginator
    {
        $paginationParams = $request->getParam(static::$PAGE_ARRAY_PARAMETER_NAME, []);

        $pageSize = min(
            (int) ($paginationParams[static::$PAGE_SIZE_KEY] ?? static::$PAGE_SIZE_DEFAULT),
            static::$PAGE_SIZE_MAX
        );

        $currentPage = (int) ($paginationParams[static::$PAGE_NUMBER_KEY] ?? 1);

        return $builder->paginate(
            $pageSize,
            ['*'],
            static::$PAGE_NUMBER_KEY,
            $currentPage
        );
    }
}
