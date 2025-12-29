<?php

namespace Modules\LoadingScreens\Models;

use Illuminate\Database\Eloquent\Model;

class PointshopPlayer extends Model
{
    protected $connection = 'pointshop';
    protected $table = 'pointshop_data';
    protected $primaryKey = 'uniqueid';
    public $incrementing = false;
    public $timestamps = false;
}
