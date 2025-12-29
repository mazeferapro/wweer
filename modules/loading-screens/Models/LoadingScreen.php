<?php

namespace Modules\LoadingScreens\Models;

use App\Models\Model;

class LoadingScreen extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'name', 'background', 'profile_cover', 'about_us', 'rules',
        'db_host', 'db_port', 'db_username', 'db_password', 'db_darkrp_database', 'db_pointshop_database', 'db_pointshop2_database'
    ];
}
