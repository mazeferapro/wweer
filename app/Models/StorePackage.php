<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;

/**
 * @property-read Server $server
 */
class StorePackage extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'id', 'server_id', 'category_id', 'name', 'cost_credits', 'cost_currency', 'valid_for', 'purchase_limit',
        'image', 'description', 'short_description', 'visible', 'order'
    ];

    public function server()
    {
        return $this->belongsTo(Server::class);
    }

    public function actions()
    {
        return $this->hasMany(StorePackageAction::class);
    }

    protected function roles()
    {
        return $this->hasManyThrough(Role::class, StorePackageAction::class, 'store_package_id', 'rid', 'id', 'payload');
    }

    public function grantedRoles()
    {
        return $this->roles()->where(['type' => 'role_grant']);
    }

    public function revokedRoles()
    {
        return $this->roles()->where(['type' => 'role_revoke']);
    }

    public function purchases()
    {
        return $this->hasMany(StorePackagePurchase::class, 'package_id', 'id');
    }

    /**
     * Returns whether the package is permanent (will not expire).
     */
    public function isPermanent(): bool
    {
        return !(bool) $this->valid_for;
    }

    public function getActivePurchasesAttribute()
    {
        global $container;
        return $this->purchases()->where('user_id', $container->auth->id())->valid()->get();
    }

    public function getPurchaseCountAttribute()
    {
        global $container;
        return $this->purchases()->where('user_id', $container->auth->id())->count();
    }

    public function scopeVisible(Builder $query)
    {
        return $query->where('visible', 1);
    }
}
