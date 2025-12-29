<?php

namespace App\Models;

use Closure;
use Hybridauth\Adapter\AdapterInterface;
use Illuminate\Contracts\Support\Arrayable;
use InvalidArgumentException;

class AuthProvider implements Arrayable
{
    protected string $name;

    protected string $identifier;

    protected ?string $iconClass;

    /**
     * @var string|callable
     */
    protected $buttonImageUrl;

    protected ?string $adapter;

    /**
     * @var array|callable
     */
    protected $adapterConfig;

    protected ?Closure $linkCommand;

    protected ?Closure $condition;

    /**
     * Sets the display name of this provider.
     *
     * @return static
     */
    public function setName(string $name)
    {
        $this->name = $name;
        return $this;
    }

    public function getIdentifier(): string
    {
        return $this->identifier;
    }

    /**
     * Sets the identifier of this provider.
     *
     * @return static
     */
    public function setIdentifier(string $identifier)
    {
        $this->identifier = $identifier;
        return $this;
    }

    /**
     * @return static
     */
    public function setIconClass(string $iconClass)
    {
        $this->iconClass = $iconClass;
        return $this;
    }

    /**
     * Sets the image URL to be used for authentication buttons.
     *
     * @return static
     */
    public function setButtonImageUrl($buttonImageUrl)
    {
        if (!is_string($buttonImageUrl) && !is_callable($buttonImageUrl))
            throw new InvalidArgumentException(
                'The button image URL must be a string ' .
                    'or a callable which returns a string.'
            );

        $this->buttonImageUrl = $buttonImageUrl;
        return $this;
    }

    /**
     * Sets the adapter class used to authenticate with this provider.
     *
     * @return static
     */
    public function setAdapter(string $adapterClass)
    {
        if (!is_a($adapterClass, AdapterInterface::class, true))
            throw new InvalidArgumentException(
                'The adapter must be an instance of ' .
                    AdapterInterface::class . '.'
            );

        $this->adapter = $adapterClass;
        return $this;
    }

    /**
     * Sets the configuration to be merged into the adapter's constructor.
     *
     * @param array|callable $adapterConfig
     * @return static
     */
    public function setAdapterConfig($adapterConfig)
    {
        if (!is_array($adapterConfig) && !is_callable($adapterConfig))
            throw new InvalidArgumentException(
                'The adapter configuration must be an array ' .
                    'or a callable which returns an array.'
            );

        $this->adapterConfig = $adapterConfig;
        return $this;
    }

    /**
     * Sets a closure returning a command to link
     * a user with this provider in-game.
     *
     * Intended for providers with no adapter.
     *
     * @param Closure(User $user): ?string $linkCommand
     * @return static
     */
    public function setLinkCommand(Closure $linkCommand)
    {
        $this->linkCommand = $linkCommand;
        return $this;
    }

    /**
     * Sets a condition to determine whether this provider should be enabled.
     *
     * @return static
     */
    public function setCondition(Closure $condition)
    {
        $this->condition = $condition;
        return $this;
    }

    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'identifier' => $this->identifier,
            'icon' => $this->iconClass ?? null,
            'button_image' => $this->buttonImageUrl ?? null,
            'adapter' => $this->adapter ?? null,
            'adapter_config' => $this->adapterConfig ?? null,
            'link_command' => $this->linkCommand ?? null,
            'enabled' => $this->condition ?? true,
        ];
    }
}
