<?php

namespace App\Database\Migrations;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Capsule\Manager as DatabaseManager;
use Illuminate\Database\Schema\Builder as SchemaBuilder;

abstract class BaseMigration
{
    protected Application $app;
    protected DatabaseManager $db;
    protected SchemaBuilder $schema;

    public final function initialize(Application $app, DatabaseManager $dbManager)
    {
        $this->app = $app;
        $this->db = $dbManager;
        $this->schema = $this->getSchemaBuilder();
    }

    /**
     * Returns whether the migrations should run.
     *
     * This is called every time incremental migrations are run;
     * if the check should be performed only once,
     * short-circuit the up method instead.
     */
    public function shouldRun(): bool
    {
        return true;
    }

    /**
     * Apply migrations.
     */
    public abstract function up(): void;

    /**
     * Roll back migrations.
     */
    public function down(): void {}

    protected function execUnprepared(string $sql): bool
    {
        return $this->db->getConnection()
            ->unprepared($sql);
    }

    private function getSchemaBuilder(): SchemaBuilder
    {
        return $this->db
            ->getConnection()
            ->getSchemaBuilder();
    }
}
