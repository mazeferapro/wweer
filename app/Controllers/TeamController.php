<?php

namespace App\Controllers;

use App\Controllers\ApiResourceController;
use App\Models\StaffMember;

class TeamController extends ApiResourceController
{
    public function __construct()
    {
        $this->model = StaffMember::class;
    }
}
