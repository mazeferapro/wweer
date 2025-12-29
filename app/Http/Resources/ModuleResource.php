<?php

namespace App\Http\Resources;

use App\Models\Module;
use App\Services\Modules\Manager as ModuleManager;
use Illuminate\Container\Container;

/**
 * @property Module $resource
 */
class ModuleResource extends JsonResource
{
    public function toArray($request): array
    {
        $data = [
            'name' => $this->resource->getName(),
            'identifier' => $identifier = $this->resource->getIdentifier(),
            'version' => $this->resource->getVersion(),
            'baseDirectory' => $this->resource->getBaseDirectory(),
        ];

        if ($identifier === ModuleManager::CORE_ID)
            return $data + [
                'loaded' => true,
                'enabled' => true,
            ];

        return $data + [
            'description' => $this->resource->getDescription(),
            'loaded' => $this->resource->isLoaded(),
            'enabled' => $this->isEnabled($this->resource),
        ];
    }

    protected function isEnabled(Module $module)
    {
        $manager = Container::getInstance()
            ->get(ModuleManager::class);

        if (!$manager instanceof ModuleManager)
            return false;

        return $manager->isEnabled($module);
    }
}
