<?php

use App\Database\Migrations\BaseMigration;
use Illuminate\Database\Schema\Blueprint;

return new class extends BaseMigration {
    public function up(): void
    {
        $this->schema->create('migrations', function (Blueprint $table) {
            $table->increments('id');
            $table->string('module_id');
            $table->string('name');
            $table->unsignedSmallInteger('index');
            $table->unsignedInteger('batch');
        });
    }

    public function down(): void
    {
        $this->schema->drop('migrations');
    }
};
