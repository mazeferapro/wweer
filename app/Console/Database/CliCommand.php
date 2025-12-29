<?php

namespace App\Console\Database;

use Illuminate\Database\Console\DbCommand;

class CliCommand extends DbCommand
{

    public function __construct()
    {
        $this->signature = 'db:cli' . substr($this->signature, 2);

        parent::__construct();
    }
}
