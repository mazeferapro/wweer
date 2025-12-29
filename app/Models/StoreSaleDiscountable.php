<?php

namespace App\Models;

class StoreSaleDiscountable extends Model
{
    public $timestamps = false;

    protected $fillable = ['id', 'store_sale_id', 'store_sale_discountable_id', 'store_sale_discountable_type', 'discount'];
}
