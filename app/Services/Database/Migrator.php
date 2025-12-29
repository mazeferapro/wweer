<?php

namespace App\Services\Database;

use App\Database\Migrations\BaseMigration;
use App\Database\Seeders\DatabaseSeeder;
use App\Models\Module;
use App\Models\Setting;
use App\Services\Helpers;
use App\Services\Modules\Manager as ModuleManager;
use DirectoryIterator;
use Illuminate\Contracts\Cache\Repository as CacheRepositoryContract;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Capsule\Manager as DatabaseManager;
use Illuminate\Database\Schema\Builder as SchemaBuilder;
use Illuminate\Support\Collection;
use Psr\Log\LoggerInterface;
use ReflectionClass;

class Migrator
{
    protected const MIGRATIONS_TABLE = 'migrations';
    protected const SETTINGS_TABLE = 'settings';
    protected const VERSION_SETTING_FORMAT = '%s_version';

    protected const MIGRATION_FILE_EXT = 'php';
    protected const SCHEMA_FILENAME = 'schema.sql';
    protected const LEGACY_MIGRATIONS_FILENAME = 'migrations.php';

    protected Application $container;
    protected DatabaseManager $db;
    protected LoggerInterface $logger;
    protected ModuleManager $moduleManager;
    protected SchemaBuilder $schema;

    protected $migrationsPaths;
    protected $schemaVersions;

    /** @var Module[] */
    protected Collection $modules;

    public function __construct(Application $app, DatabaseManager $dbManager, LoggerInterface $logger, ModuleManager $moduleManager)
    {
        $this->container = $app;
        $this->db = $dbManager;
        $this->logger = $logger;
        $this->moduleManager = $moduleManager;
        $this->schema = $dbManager->getConnection()->getSchemaBuilder();

        $this->migrationsPaths = new Collection([ModuleManager::CORE_ID => \base_path('database/migrations/')]);
        $this->schemaVersions  = new Collection([ModuleManager::CORE_ID => \CORE_SCHEMA_VERSION]);

        $this->modules = $moduleManager->getModules(true)
            ->filter(static fn (Module $module) => $module->isLoaded());
    }

    protected function getMigrationsPath(string $moduleIdentifier): ?string
    {
        return $this->migrationsPaths->get($moduleIdentifier);
    }

    public function setMigrationsPath(Module $module, string $path): void
    {
        $path .= \DIRECTORY_SEPARATOR;
        if (!\is_dir($path))
            return;

        $this->migrationsPaths->put($module->getIdentifier(), $path);
    }

    protected function getSchemaVersion(Module $module): ?string
    {
        return $this->schemaVersions->get($module->getIdentifier());
    }

    public function setSchemaVersion(Module $module, string $version): void
    {
        $this->schemaVersions->put($module->getIdentifier(), $version);
    }

    protected function hasSchema(Module $module): bool
    {
        if (ModuleManager::CORE_ID === ($identifier = $module->getIdentifier()))
            return true;

        if (empty($path = $this->getMigrationsPath($identifier)))
            return false;

        return is_file($path . static::SCHEMA_FILENAME);
    }

    protected function getSchema(Module $module): ?string
    {
        if (empty($path = $this->getMigrationsPath($module->getIdentifier())))
            return null;

        return file_get_contents($path . static::SCHEMA_FILENAME) ?: null;
    }

    protected function hasMigrations(Module $module): bool
    {
        if (ModuleManager::CORE_ID === ($identifier = $module->getIdentifier()))
            return true;

        return !empty($this->getMigrationFilenames($identifier));
    }

    protected function getMigrationFilenames(string $moduleIdentifier): array
    {
        if (empty($path = $this->getMigrationsPath($moduleIdentifier)))
            return [];

        $filenames = [];

        foreach (new DirectoryIterator($path) as $item) {
            if ($item->isDot())
                continue;

            if ($item->isFile() && $item->getExtension() === static::MIGRATION_FILE_EXT)
                $filenames[] = $item->getFilename();
        }

        natsort($filenames);
        if (end($filenames) === static::LEGACY_MIGRATIONS_FILENAME)
            array_unshift($filenames, array_pop($filenames));

        return $filenames;
    }

    protected function getMigrations(string $moduleIdentifier, ?iterable $filenames = null): array
    {
        $migrations = [];
        $path = $this->getMigrationsPath($moduleIdentifier);
        $filenames ??= $this->getMigrationFilenames($moduleIdentifier);

        foreach ($filenames as $filename) {
            if (!\is_file($filePath = $path . $filename))
                continue;

            $migration = include $filePath;

            is_array($migration) ?
                $migrations = array_merge($migrations, $migration) :
                $migrations[] = $migration;
        }

        return $migrations;
    }

    /**
     * Convert a period-delimited version string to an integer.
     */
    public static function versionStringToInt(string $version): int
    {
        $tempString = '';

        foreach (explode('.', $version) as $part)
            $tempString .= sprintf('%02d', $part);

        return (int) $tempString;
    }

    protected function getLatestBatch(): int
    {
        if (!$this->schema->hasTable(static::MIGRATIONS_TABLE))
            return -1;

        $latest = $this->db->table(static::MIGRATIONS_TABLE)
            ->orderByDesc('batch')
            ->first();

        return $latest ?
            (int) $latest->batch :
            -1;
    }

    protected function getAppliedMigrations(?Module $module = null): Collection
    {
        if (!$this->schema->hasTable(static::MIGRATIONS_TABLE))
            return new Collection();

        $query = $this->db->table(static::MIGRATIONS_TABLE);

        if (isset($module))
            $query->where('module_id', $module->getIdentifier());

        return $query->get();
    }

    protected function setAppliedMigration(Module $module, string $name, int $index, int $batch): bool
    {
        return $this->db->table(static::MIGRATIONS_TABLE)->insert([
            'module_id' => $module->getIdentifier(),
            'name' => $name,
            'index' => $index,
            'batch' => $batch,
        ]);
    }

    protected function getMigrationName(BaseMigration $migration): ?string
    {
        $reflector = new ReflectionClass($migration);

        if ($name = $reflector->getFileName())
            return \str_replace('.' . static::MIGRATION_FILE_EXT, '', \basename($name));

        return null;
    }

    protected function getDatabaseVersion(Module $module): int
    {
        $version = Setting::getByCategory('updater')
            ->get(sprintf(static::VERSION_SETTING_FORMAT, $module->getIdentifier()));

        if ($version === null)
            return 0;

        return static::versionStringToInt($version);
    }

    /**
     * Cached return value for subsequent calls.
     */
    protected bool $hasPendingMigrations;

    public function hasPendingMigrations(): bool
    {
        if (isset($this->hasPendingMigrations))
            return $this->hasPendingMigrations;

        foreach ($this->modules as $module) {
            if (empty($this->getMigrationsPath($module->getIdentifier())))
                continue;

            if ($this->getDatabaseVersion($module) < static::versionStringToInt($module->getVersion())) {
                $this->hasPendingMigrations = true;
                return true;
            }
        }

        $this->hasPendingMigrations = false;
        return false;
    }

    protected function setDatabaseVersion(Module $module, string $version): bool
    {
        return $this->db->table(static::SETTINGS_TABLE)
            ->updateOrInsert([
                'category' => 'updater',
                'setting' => sprintf(static::VERSION_SETTING_FORMAT, $module->getIdentifier()),
            ], [
                'value' => $version,
            ]);
    }

    protected function execUnprepared(string $sql): bool
    {
        return $this->db->getConnection()
            ->unprepared($sql);
    }

    /**
     * Applies the module's schema to the database and stores its version.
     */
    protected function applySchema(Module $module): int
    {
        $sql = $this->getSchema($module);
        $version = $this->getSchemaVersion($module) ?: $module->getVersion();

        $this->logger->info(sprintf('Applying module "%s" database schema "%s"', $module->getIdentifier(), $version));

        $this->execUnprepared($sql);
        $this->setDatabaseVersion($module, $version);

        return static::versionStringToInt($version);
    }

    protected static function evaluateCondition($condition): bool
    {
        return is_callable($condition) ? $condition() : $condition;
    }

    /**
     * Applies any pending migrations for the given module to the database.
     */
    protected function applyMigrations(Module $module, int $batch, ?int $databaseVersion = null): int
    {
        $appliedMigrations = $this->getAppliedMigrations($module);
        $migrations = $this->getMigrations($module->getIdentifier());

        $messageFormatUp = 'Applying module "%s" database migration "%s"';

        $count = 0;
        $index = null;
        $prevName = null;

        foreach ($migrations as $migration) {
            if ($migration instanceof BaseMigration) {
                $name = $this->getMigrationName($migration);
                $index = $name === $prevName ? ++$index : 0;
                $prevName = $name;

                if ($appliedMigrations->where('name', $name)->where('index', $index)->isNotEmpty())
                    continue;

                $this->container->call([$migration, 'initialize']);

                if (!$migration->shouldRun())
                    continue;

                $this->logger->info(sprintf($messageFormatUp, $module->getIdentifier(), $name));

                $migration->up();
                $this->setAppliedMigration($module, $name, $index, $batch);
                ++$count;
            } else if (is_array($migration)) { // Legacy migrations.
                $migrationVersion = static::versionStringToInt($migration['version']);
                $databaseVersion ??= $this->getDatabaseVersion($module);

                if ($databaseVersion >= $migrationVersion)
                    continue;

                if (static::evaluateCondition($migration['condition'] ?? true)) {
                    $this->logger->info(sprintf($messageFormatUp, $module->getIdentifier(), $migration['version']));

                    $this->execUnprepared(is_callable($sql = $migration['sql']) ? $sql() : $sql);
                }

                $this->setDatabaseVersion($module, $migration['version']);
                $databaseVersion = $migrationVersion;
                ++$count;
            }
        }

        return $count;
    }

    /**
     * Unapplies the given migrations from the database.
     */
    protected function rollbackMigrations(Collection $migrations): int
    {
        if ($migrations->isEmpty())
            return 0;

        $count = 0;

        foreach ($migrations as $migration) {
            $filename = $migration->name . '.' . static::MIGRATION_FILE_EXT;
            $instance = $this->getMigrations($migration->module_id, [$filename])[$migration->index] ?? null;

            if (!$instance instanceof BaseMigration)
                continue;

            $this->logger->info(sprintf('Unapplying module "%s" database migration "%s"', $migration->module_id, $migration->name));

            $this->container->call([$instance, 'initialize']);
            $instance->down();

            // The first migration includes the "migrations" table itself.
            if ((int) $migration->id !== 1)
                $this->db->table(static::MIGRATIONS_TABLE)
                    ->where('id', $migration->id)
                    ->delete();

            ++$count;
        }

        return $count;
    }

    protected function runProductionSeeders(): void
    {
        $this->container->get(DatabaseSeeder::class)->run(true);
    }

    protected function clearCache(): void
    {
        $this->container->get(CacheRepositoryContract::class)->flush();
        Helpers::removeRecursively(\storage_path('cache' . \DIRECTORY_SEPARATOR . 'twig'));
    }

    /**
     * Run all pending schemas and migrations.
     */
    public function run(): int
    {
        $batch = $this->getLatestBatch() + 1;
        $count = 0;

        try {
            foreach ($this->modules as $module) {
                if (empty($this->getMigrationsPath($module->getIdentifier())))
                    continue;

                $databaseVersion = $this->getDatabaseVersion($module);

                try {
                    if ($this->hasSchema($module)) {
                        if ($databaseVersion <= 0) {
                            $databaseVersion = $this->applySchema($module);
                            ++$count;
                        } else {
                            $schemaVersion = $this->getSchemaVersion($module);
                            if (!empty($schemaVersion) && static::versionStringToInt($schemaVersion) > $databaseVersion) {
                                $legacyMigrations = $this->getMigrations($module->getIdentifier(), [static::LEGACY_MIGRATIONS_FILENAME]);

                                // Schemas are always squashed with legacy migrations.
                                // Only throw if squashed from (pruned) class-based migrations.
                                if (empty($legacyMigrations) || $schemaVersion !== end($legacyMigrations)['version']) {
                                    $message = 'Squashed schema version is more recent than the database version.'
                                        . " Downgrade the module \"{$module->getIdentifier()}\" to apply incremental migrations.";
                                    throw new \Exception($message);
                                }
                            }
                        }
                    }

                    if ($this->hasMigrations($module))
                        $count += $this->applyMigrations($module, $batch, $databaseVersion);

                    if (static::versionStringToInt($version = $module->getVersion()) > 0)
                        $this->setDatabaseVersion($module, $version);
                } catch (\Throwable $throwable) {
                    if (ModuleManager::CORE_ID === $module->getIdentifier())
                        throw $throwable;

                    $this->logger->error(
                        sprintf('Disabling module "%s" due to database migration failure', $module->getIdentifier()),
                        ['exception' => $throwable]
                    );

                    $this->moduleManager->disable($module);
                    continue;
                }
            }

            $this->runProductionSeeders();
        } finally {
            $this->clearCache();
        }

        return $count;
    }

    public function rollback(?string $moduleIdentifier = null, ?string $name = null): int
    {
        if (!$this->schema->hasTable(static::MIGRATIONS_TABLE))
            return 0;

        $query = $this->db->table(static::MIGRATIONS_TABLE)
            ->orderByDesc('batch')
            ->orderByDesc('id');

        $migrations = null;
        $batch = null;

        if (!empty($moduleIdentifier)) {
            $query->where('module_id', $moduleIdentifier);

            if (!empty($name)) $query
                ->where('name', 'like', $name . '%')
                ->limit(1);
            else {
                $batch = $query->clone()->limit(1)->first()->batch ?? -1;
            }
        } else {
            $batch = $this->getLatestBatch();
        }

        if (isset($batch)) {
            if ($batch < 0)
                return 0;

            $query->where('batch', $batch);
        }

        $migrations = $query->get();

        return $this->rollbackMigrations($migrations);
    }
}
