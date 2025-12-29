<?php

namespace App\Http\Resources;

use App\Models\Server;
use App\Services\Storage;
use Illuminate\Container\Container;
use Illuminate\Http\Resources\MissingValue;
use Psr\Http\Message\UriInterface;

/**
 * @property Server $resource
 */
class ServerResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'game' => $this->game,
            'address' => $this->address,
            'port' => $this->port,
            'query_port' => $this->query_port,
            'image_url' => $this->imageUrl,
            'account_source_id' => $this->accountSourceId,
            'map' => $this->map ?? new MissingValue(),
            'players' => $this->players ?? new MissingValue(),
            'maxplayers' => $this->maxplayers ?? new MissingValue(),
            'metadata' => [
                'map' => is_array($map = $this->resource->getMetadatum('map')) ?
                    $this->handleMapImage($map, $request->getUri()) : new MissingValue(),
                'game' => $this->resource->getMetadatum('game', new MissingValue()),
            ],
        ];
    }

    protected function handleMapImage(array $map, UriInterface $uri): array
    {
        if (array_key_exists($pathKey = 'image_blob_path', $map)) {
            $storagePath = "game-integration/servers/{$this->id}/{$map[$pathKey]}";
            unset($map[$pathKey]);

            if (static::getStorage()->has($storagePath, Storage::VISIBILITY_PUBLIC)) {
                $version = crc32($map['file_url'] ?? $map['seed'] ??  '');
                $map['image_url'] = $uri->withPath("/api/blobs/{$storagePath}")
                    ->withQuery("v={$version}");
            }
        }

        return $map;
    }

    protected static function getStorage(): ?Storage
    {
        $storage = Container::getInstance()->get(Storage::class);
        return $storage instanceof Storage ? $storage : null;
    }
}
