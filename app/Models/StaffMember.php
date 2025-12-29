<?php

namespace App\Models;

class StaffMember extends Model
{
    protected $table = 'team';
    protected $primaryKey = 'user_id';

    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = ['user_id', 'nameoverride', 'server', 'image', 'order'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function serverRelationship()
    {
        return $this->hasOne(Server::class, 'id', 'server');
    }
}
