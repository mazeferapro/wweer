<?php

namespace Modules\LoadingScreens\Models;

use Illuminate\Database\Eloquent\Model;

class DarkRpPlayer extends Model
{
    protected $connection = 'darkrp';
    protected $table = 'darkrp_player';
    protected $primaryKey = 'uid';
    public $incrementing = false;
    public $timestamps = false;
}
