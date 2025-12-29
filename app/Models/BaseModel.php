<?php

namespace App\Models;

use App\Models\Traits\Macroable;
use App\Traits\Auditable;
use App\Traits\QueryConstructible;
use App\Traits\Webhookable;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model as Eloquent;
use Kekalainen\EloquentConcurrency\CanRunOrCreateConcurrently;

abstract class BaseModel extends Eloquent
{
    use Auditable;
    use CanRunOrCreateConcurrently;
    use Macroable;
    use QueryConstructible;
    use Webhookable;
    use HasFactory;

    protected $connection = 'default';

    protected $casts = [
        'order' => 'integer',
    ];

    protected $dates = [
        'created',
        'created_at',
        'timestamp',
        'updated_at',
    ];

    protected $hidden = [
        'laravel_through_key'
    ];

    public function scopeWithWhereHas(Builder $query, string $relation, Closure $constraint): Builder
    {
        return $query->with($relation, $constraint)->whereHas($relation, $constraint);
    }
}
