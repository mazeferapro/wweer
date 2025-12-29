<?php

namespace App\Controllers\Traits;

use Illuminate\Database\Eloquent\Builder;
use Slim\Http\ServerRequest;

trait OrdersQueries
{
    /**
     * The attributes by which a query may be ordered.
     */
    protected array $allowedOrderAttributes = [];

    /**
     * Applies the specified order to the given query.
     *
     * @param ServerRequest|array $order
     */
    protected function applyOrder(Builder $builder, $order): void
    {
        if (is_a($order, ServerRequest::class))
            $order = $order->getParam('order');

        if (!is_array($order))
            return;

        foreach ($order as $attribute => $direction) {
            if (!in_array($attribute, $this->allowedOrderAttributes))
                continue;

            $direction = strtoupper($direction) === 'ASC' ?
                'ASC' : 'DESC';

            $builder->getQuery()
                ->orderBy($attribute, $direction);
        }
    }
}
