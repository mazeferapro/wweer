<?php

namespace App\Models;

class StorePackageActionExecution extends BaseModel
{
    public const STATUS_QUEUED = 'QUEUED';
    public const STATUS_PENDING = 'PENDING';
    public const STATUS_SUCCEEDED = 'SUCCEEDED';
    public const STATUS_FAILED = 'FAILED';

    protected static $auditTriggerEvents = [];

    protected $fillable = [
        'store_package_action_id',
        'store_package_purchase_id',
        'status',
        'error',
    ];

    public function storePackageAction()
    {
        return $this->belongsTo(StorePackageAction::class);
    }
}
