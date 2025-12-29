<?php

namespace App\Models;

use App\Events\User\{
    ExternalAccountLinked,
    ExternalAccountUnlinked,
};

/**
 * A model for mappings between local users and accounts from external sources.
 *
 * @property string $source_id The identifier of the source. Corresponds to an auth provider identifier, if available.
 */
class UserExternalAccount extends BaseModel
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'source_id',
        'external_account_id',
    ];

    protected $dispatchesEvents = [
        'created' => ExternalAccountLinked::class,
        'deleted' => ExternalAccountUnlinked::class,
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
