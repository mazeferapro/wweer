<?php

namespace App\Services;

use App\Models\BaseModel;
use App\Models\Model;
use App\Models\Module;
use Illuminate\Container\Container;

class ClassFinder
{
    /**
     * Generate and validate fully qualified class names based on a namespace prefix and files located in a corresponding base directory.
     */
    public static function findClasses(string $namespacePrefix, string $baseDir): array
    {
        if (!is_dir($baseDir)) return [];

        $classes = array_map(
            static fn (string $fileName) => $namespacePrefix . '\\' . str_replace('.php', '', $fileName),
            scandir($baseDir)
        );

        $classes = array_filter($classes, static fn ($class) => class_exists($class));

        return $classes;
    }

    public static function getModuleNamespaceDirs(): array
    {
        $container = Container::getInstance();
        if (!$container->has('modules')) return [];

        return $container->get('modules')
            ->filter(static fn (Module $module) => $module->isLoaded())
            ->flatMap(static fn (Module $module) => [$module->getNamespacePrefix() => $module->getPsr4BaseDirectory()])
            ->toArray();
    }

    /**
     * Get all root-level classes in the given subnamespace of each module filtered by a callable.
     */
    public static function getFilteredClasses(string $subNamespace, callable $filter): array
    {
        $moduleNamespaceDirs = self::getModuleNamespaceDirs();
        $subNamespaceSubPath = str_replace('\\', '/', $subNamespace);

        $classes = self::findClasses("App\\$subNamespace", __DIR__ . "/../$subNamespaceSubPath");

        foreach ($moduleNamespaceDirs as $namespacePrefix => $baseDir)
            $classes = array_merge($classes, self::findClasses($namespacePrefix . $subNamespace, "$baseDir/$subNamespaceSubPath"));

        $classes = array_values(array_filter($classes, static fn ($class) => $filter($class)));

        return $classes;
    }

    /**
     * Get the names of all classes that extend \App\Models\BaseModel.
     */
    public static function getModelClasses(): array
    {
        return self::getFilteredClasses('Models', static fn ($class) => is_subclass_of($class, BaseModel::class) && $class !== Model::class);
    }
}
