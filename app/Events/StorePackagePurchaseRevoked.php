<?php

namespace App\Events;

use App\Models\StorePackagePurchase;

class StorePackagePurchaseRevoked
{
    public StorePackagePurchase $storePackagePurchase;

    public function __construct(StorePackagePurchase $storePackagePurchase)
    {
        $this->storePackagePurchase = $storePackagePurchase;
    }
}
