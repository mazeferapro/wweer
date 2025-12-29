<?php

namespace App\Controllers;

use App\Models\StoreSaleDiscountable;

class StoreSaleDiscountableController extends ApiResourceController
{
    public function __construct()
    {
        $this->model = StoreSaleDiscountable::class;
    }
}
