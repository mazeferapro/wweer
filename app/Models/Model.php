<?php

namespace App\Models;

use GeneaLabs\LaravelModelCaching\Traits\Cachable;

abstract class Model extends BaseModel
{
    use Cachable;
}
