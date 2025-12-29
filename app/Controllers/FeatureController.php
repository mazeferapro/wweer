<?php

namespace App\Controllers;

use App\Controllers\ApiResourceController;
use App\Models\Feature;

class FeatureController extends ApiResourceController
{
    public function __construct()
    {
        $this->model = Feature::class;
    }
}
