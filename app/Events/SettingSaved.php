<?php

namespace App\Events;

use App\Models\Setting;

class SettingSaved
{
    public $setting;

    public function __construct(Setting $setting)
    {
        $this->setting = $setting;
    }
}
