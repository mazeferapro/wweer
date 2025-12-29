<?php

namespace App\Models;

class Feature extends Model
{
    public $timestamps = false;

    protected $fillable = ['title', 'description', 'icon', 'order'];
}
