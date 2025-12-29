<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Casts\AsCollection;

/**
 * This trait facilitates the storage and retrieval of metadata for Eloquent models.
 *
 * Requires a "metadata" JSON column in the model's schema definition.
 *
 * @property \Illuminate\Support\Collection|null $metadata
 */
trait HasMetadata
{
    /**
     * Initializes the trait for a model instance.
     */
    protected function initializeHasMetadata(): void
    {
        $this->mergeCasts([
            'metadata' => AsCollection::class,
        ]);
    }

    /**
     * Returns the piece of metadata corresponding to the given key.
     *
     * @return mixed
     */
    public function getMetadatum(string $key, $fallback = null)
    {
        if (!isset($this->metadata))
            return $fallback;

        return $this->metadata->get($key, $fallback);
    }

    /**
     * Sets the given piece of metadata.
     *
     * Empty values are unset.
     *
     * @return static
     */
    public function setMetadatum(string $key, $value)
    {
        $this->initializeMetadataAttribute();

        empty($value) ?
            $this->metadata->forget($key) :
            $this->metadata->put($key, $value);

        return $this;
    }

    /**
     * Merges the given associative array with any existing metadata.
     *
     * Keys corresponding to empty values are unset.
     *
     * @return static
     */
    public function mergeMetadata(array $metadata)
    {
        foreach ($metadata as $key => $value)
            $this->setMetadatum($key, $value);

        return $this;
    }

    /**
     * Initializes the model's metadata collection attribute.
     *
     * @return static
     */
    protected function initializeMetadataAttribute()
    {
        $this->metadata ??= [];

        return $this;
    }
}
