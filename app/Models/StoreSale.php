<?php

namespace App\Models;

use Traversable;

class StoreSale extends BaseModel
{
    public $timestamps = false;

    protected $fillable = ['id', 'name', 'description', 'color', 'base_discount', 'starts_at', 'ends_at', 'order'];

    protected $dates = [
        'starts_at',
        'ends_at'
    ];

    public function discountables()
    {
        return $this->hasMany(StoreSaleDiscountable::class);
    }

    /**
     * Computes and assigns discounted cost attributes to multiple packages.
     */
    public function computeDiscountedCosts(Traversable $packages)
    {
        foreach ($packages as $package)
            $this->computeDiscountedCost($package);
    }

    /**
     * Computes and assigns discounted cost attributes to a package.
     */
    public function computeDiscountedCost(StorePackage $package)
    {
        $discount = $this->base_discount;

        foreach ($this->discountables as $discountable) {
            if ($discountable->store_sale_discountable_type === Server::class) {
                if ($discountable->store_sale_discountable_id == $package->server_id)
                    $discount = $discountable->discount;
            } else if ($discountable->store_sale_discountable_id == $package->id) {
                $discount = $discountable->discount;
                break;
            }
        }

        $discount = max(min($discount, 100), 0);

        $package->cost_credits_discounted = ceil($package->cost_credits / 100 * (100 - $discount));
        $package->cost_currency_discounted = ceil($package->cost_currency / 100 * (100 - $discount));
    }

    public function scopeActive($query)
    {
        $query->whereRaw('starts_at <= NOW()')->where(function ($query) {
            $query->whereRaw('ends_at > NOW()')->orWhereNull('ends_at');
        })->orderBy('order');
    }

    public function getColorAttribute($value)
    {
        $color = $value ?? 'DC3545';
        return "#$color";
    }

    public function setColorAttribute($value)
    {
        $this->attributes['color'] = str_replace('#', '', $value);
    }
}
