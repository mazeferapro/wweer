<?php

namespace App\Controllers;

use App\Controllers\ApiResourceController;
use App\Models\NavbarLink;

class NavbarLinkController extends ApiResourceController
{
    public function __construct()
    {
        $this->model = NavbarLink::class;
    }
}
