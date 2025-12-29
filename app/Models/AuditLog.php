<?php

namespace App\Models;

class AuditLog extends BaseModel
{
    public $timestamps = false;
    protected $guarded = [];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function auditableUser()
    {
        return $this->belongsTo(User::class, 'auditable_user_id');
    }
}
