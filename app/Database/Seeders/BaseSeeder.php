<?php

namespace App\Database\Seeders;

use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Database\Seeder;

abstract class BaseSeeder extends Seeder
{
    protected function orderSequence(int $count)
    {
        return static fn (Sequence $sequence) => ['order' => $count + 1 + $sequence->index];
    }
}
