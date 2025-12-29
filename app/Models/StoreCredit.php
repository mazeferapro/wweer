<?php

namespace App\Models;

use App\Events\StoreCreditSaving;
use App\Traits\HasMetadata;
use Illuminate\Database\Eloquent\Builder;

class StoreCredit extends BaseModel
{
    use HasMetadata;

    protected static $auditTriggerEvents = [];

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'balance',
        'actor_user_id',
    ];

    protected $dispatchesEvents = [
        'saving' => StoreCreditSaving::class,
    ];

    protected static function booted()
    {
        static::addGlobalScope('order', function (Builder $builder) {
            $builder->orderBy('created_at', 'desc');
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
