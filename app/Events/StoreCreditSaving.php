<?php

namespace App\Events;

use App\Models\StoreCredit;

class StoreCreditSaving
{
    public $storeCredit;

    public function __construct(StoreCredit $storeCredit)
    {
        $this->storeCredit = $storeCredit;
    }
}
