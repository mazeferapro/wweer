<?php

namespace App\Models;

class NavbarLink extends Model
{
    public $timestamps = false;

    protected $fillable = ['name', 'icon', 'url', 'nested_links', 'admin_only', 'order'];

    protected $casts = [
        'nested_links' => 'array'
    ];

    public function getNestedLinksAttribute($value): array
    {
        return $value ? json_decode($value, true) : [];
    }
}
