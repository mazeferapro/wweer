<?php

namespace App\Models;

use App\Events\StorePackagePurchaseCreated;
use App\Events\StorePackagePurchaseRevoked;
use App\Events\StorePackagePurchaseUpdated;
use App\Traits\HasMetadata;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

/**
 * @property-read StorePackage $storePackage
 */
class StorePackagePurchase extends BaseModel
{
    use HasMetadata;

    public $timestamps = false;

    protected $guarded = [];

    protected $hidden = [
        'metadata',
        'storePackage',
    ];

    protected $dates = [
        'purchased_at',
        'expires_at',
    ];

    protected $dispatchesEvents = [
        'created' => StorePackagePurchaseCreated::class,
        'updated' => StorePackagePurchaseUpdated::class,
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function storePackage()
    {
        return $this->hasOne(StorePackage::class, 'id', 'package_id');
    }

    public function storePayment()
    {
        return $this->hasOne(StorePayment::class, 'id', 'payment_id');
    }

    public function storeCredit()
    {
        return $this->belongsTo(StoreCredit::class);
    }

    public function actionExecutions()
    {
        return $this->hasMany(StorePackageActionExecution::class);
    }

    /**
     * Scope a query to only include purchases which may expire (are not permanent).
     */
    public function scopeTimed(Builder $query): void
    {
        $query->whereNotNull('expires_at');
    }

    /**
     * Scope a query to only include purchases which are permanent (will not expire).
     */
    public function scopePermanent(Builder $query): void
    {
        $query->whereNull('expires_at');
    }

    /**
     * Scope a query to only include purchases which are currently not expired.
     */
    public function scopeValid(Builder $query): void
    {
        $query->where('expires_at', '>', Carbon::now())
            ->orWhere->permanent();
    }

    public function getPackageAttribute()
    {
        return $this->storePackage;
    }

    public function getPackageNameAttribute(): ?string
    {
        if ($name = $this->getMetadatum('package_name'))
            return $name;

        if ($this->package_id !== null)
            return $this->storePackage->name;

        return null;
    }

    public function getCreditsSpentAttribute(): ?int
    {
        if ($this->payment_id !== null)
            return null;

        if ($this->store_credit_id !== null) {
            $amount = $this->storeCredit->getMetadatum('amount');
            return $amount ? -$amount : null;
        }

        return $this->getMetadatum('package_cost_credits');
    }

    /**
     * Sets a package purchase to expire immediately.
     */
    public function revoke(): bool
    {
        if (
            isset($this->expires_at) &&
            Carbon::now()->gt($this->expires_at)
        )
            return true;

        if ($saved = $this->update([
            'expires_at' => Carbon::now(),
        ]))
            static::$dispatcher->dispatch(new StorePackagePurchaseRevoked($this));

        return $saved;
    }
}
