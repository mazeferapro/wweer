<?php

namespace App\Listeners\Store;

use App\Events\StorePackagePurchaseRevoked as Event;

class SendPackagePurchaseRevokedNotification
{
    public function handle(Event $event)
    {
        $purchase = $event->storePackagePurchase;

        $purchase->user->notify('package_purchase_revoked', [
            'package_name' => $purchase->storePackage->name,
        ]);
    }
}
