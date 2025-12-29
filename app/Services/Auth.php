<?php

namespace App\Services;

use App\Events\Auth\{
    Authenticated,
    Login,
    Logout,
    SessionIdUpdated,
};
use App\Exceptions\Auth\{
    AuthenticationException,
    AuthException,
};
use App\Models\AuthProvider;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Hybridauth\Adapter\AdapterInterface;
use Illuminate\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Psr\Log\LoggerInterface;

class Auth
{
    /**
     * Cached return value for subsequent calls.
     */
    protected ?User $authUser;

    protected Container $container;
    protected Dispatcher $dispatcher;
    protected LoggerInterface $logger;

    protected static array $providers = [];

    public function __construct(Container $container, Dispatcher $dispatcher, LoggerInterface $logger)
    {
        $this->container = $container;
        $this->dispatcher = $dispatcher;
        $this->logger = $logger;
    }

    public function user(): ?User
    {
        if (!$this->check())
            return null;

        if (isset($this->authUser))
            return $this->authUser;

        $this->authUser = User::find($userId = $this->id());

        if (!isset($this->authUser)) {
            $this->destroySession();

            throw new AuthException("Invalid session (user {$userId} not found).");
        }

        return $this->authUser;
    }

    public function check(): bool
    {
        return $this->id() !== null;
    }

    public function id(): ?int
    {
        return $_SESSION['user_id'] ?? null;
    }

    public function setId(int $id): void
    {
        $this->authUser = null;
        $_SESSION['user_id'] = $id;
    }

    public function sessionId(): string
    {
        return session_id() ?? '';
    }

    public function startOrRegenerateSession(): bool
    {
        if (session_status() !== \PHP_SESSION_ACTIVE)
            $started = session_start();

        if (!isset($_COOKIE[session_name()]))
            return $started ?? true;

        $originalSessionId = $this->sessionId();

        if (!session_regenerate_id())
            return false;

        $this->dispatcher->dispatch(new SessionIdUpdated($this, $originalSessionId));

        return true;
    }

    /**
     * Opens the session data for writing and deletes it.
     */
    protected function destroySession(): bool
    {
        if (session_status() !== \PHP_SESSION_ACTIVE)
            session_start();

        return session_destroy();
    }

    /**
     * Authenticate with a provider and create, update or link a user.
     *
     * @throws AuthenticationException
     */
    public function authenticate(string $provider, array $config = []): void
    {
        $adapter = $this->getAdapter($provider, $config);

        $adapter->authenticate();

        $userProfile = $adapter->getUserProfile();

        if ($userProfile->identifier === null)
            throw (new AuthenticationException())
                ->setStatusCode(503);

        if (!$this->check()) {
            $user = $this->updateOrCreateUserForProvider(
                $provider,
                $userProfile->identifier,
                $userProfile->displayName,
                $userProfile->photoURL
            );

            $this->setId($user->id);

            $this->dispatcher->dispatch(new Login($this, $provider, $adapter));
        } else {
            $this->linkUserToProvider($this->user(), $provider, $userProfile->identifier);
        }

        $this->dispatcher->dispatch(new Authenticated($this, $provider, $adapter));
    }

    /**
     * @throws AuthException
     */
    protected function getAdapter(string $provider, array $config = []): AdapterInterface
    {
        $providerData = $this->getProvider($provider);

        if (!$providerData || !static::isAuthenticatable($providerData))
            throw new AuthException('auth_invalid_provider_description');

        ['adapter' => $adapter, 'adapter_config' => $adapterConfig] = $providerData;

        if ($adapterConfig)
            $config = array_merge($config, is_callable($adapterConfig) ?
                $this->container->call($adapterConfig) : $adapterConfig);

        return new $adapter($config);
    }

    protected function updateOrCreateUserForProvider(string $providerKey, string $externalAccountId, ?string $name = null, ?string $avatarUrl = null): User
    {
        $updateAttributes = ['name' => $name, 'last_online' => Carbon::now()];

        if (!empty($avatarUrl))
            $updateAttributes['avatar'] = $avatarUrl;

        $user = User::externalAccountLinked($providerKey, $externalAccountId)->first();

        if ($user)
            $user->update($updateAttributes);
        else {
            $user = User::create($updateAttributes);
            $user->linkExternalAccount($providerKey, $externalAccountId);
        }

        return $user;
    }

    /**
     * @throws AuthenticationException
     */
    protected function linkUserToProvider(User $user, string $provider, string $identifier): bool
    {
        if ($user->getExternalAccountId($provider) === $identifier)
            return true;

        if (User::externalAccountLinked($provider, $identifier)->exists())
            throw (new AuthenticationException('auth_account_already_linked_description'))
                ->setStatusCode(403);

        return (bool) $user->linkExternalAccount($provider, $identifier);
    }

    public function logout(): bool
    {
        if (!$this->check())
            return false;

        $user = $this->user();
        $sessionId = $this->sessionId();

        if (!$this->destroySession())
            return false;

        $this->dispatcher->dispatch(new Logout($this, $user, $sessionId));

        return true;
    }

    public function isImpersonator(): bool
    {
        return isset($_SESSION['impersonator_user_id']);
    }

    public function impersonateId(int $id): void
    {
        if (!$this->check() || $this->isImpersonator())
            return;

        if (session_status() !== \PHP_SESSION_ACTIVE)
            session_start();

        $_SESSION['impersonator_user_id'] = $this->id();
        $this->setId($id);
    }

    public function impersonatorId(): ?int
    {
        return $_SESSION['impersonator_user_id'] ?? null;
    }

    public function unimpersonate(): void
    {
        if (!$this->isImpersonator())
            return;

        if (session_status() !== \PHP_SESSION_ACTIVE)
            session_start();

        $this->setId($_SESSION['impersonator_user_id']);
        unset($_SESSION['impersonator_user_id']);
    }

    /**
     * @throws AuthException
     */
    public function unlink(User $user, string $provider): bool
    {
        if ($this->getPrimaryProviderKey() === $provider)
            throw new AuthException('auth_primary_provider_link_required_description');

        $providerData = $this->getProviders()[$provider] ?? null;

        if ($providerData === null)
            throw new AuthException('auth_invalid_provider_description');

        if (($externalAccountLink = $user->getExternalAccount($provider)) === null)
            return true;

        if (
            static::isAuthenticatable($providerData) &&
            count($this->getLinkedAuthenticatableProviders($user)) <= 1
        )
            throw new AuthException('auth_insufficient_linked_provider_count_description');

        return $externalAccountLink->delete();
    }

    /**
     * Returns the linked providers which the given user can authenticate with.
     */
    protected function getLinkedAuthenticatableProviders(User $user): array
    {
        return array_filter(
            $this->getProviders(),
            fn ($provider, $providerKey) =>
            static::isAuthenticatable($provider) &&
                $user->getExternalAccount($providerKey) !== null,
            \ARRAY_FILTER_USE_BOTH
        );
    }

    /**
     * Returns the providers which contain an adapter for authentication.
     */
    public static function getAuthenticatableProviders(): array
    {
        return array_filter(
            static::getProviders(),
            static fn ($provider) => static::isAuthenticatable($provider)
        );
    }

    /**
     * Returns whether a provider contains an adapter for authentication.
     */
    public static function isAuthenticatable(array $provider): bool
    {
        return is_a($provider['adapter'] ?? null, AdapterInterface::class, true);
    }

    /**
     * @deprecated 2.13.0
     */
    public function isOwner(): bool
    {
        return $this->check() && $this->user()->isLicensee();
    }

    public function isSuperAdmin(): bool
    {
        return $this->check() && $this->user()->isSuperAdmin();
    }

    public function isAdmin(): bool
    {
        return $this->check() && $this->user()->isAdmin();
    }

    public function isBanned(): bool
    {
        return $this->check() && $this->user()->isBannedFromWeb();
    }

    public function hasPermission(string $name): bool
    {
        return $this->check() && $this->user()->hasPermission($name);
    }

    public function canBan(): bool
    {
        return $this->hasPermission('bans_manage');
    }

    /**
     * Registers the given auth provider.
     */
    public static function registerProvider(AuthProvider $provider): void
    {
        static::$providers[$provider->getIdentifier()] = $provider->toArray();
    }

    public static function getProviders(): array
    {
        $container = Container::getInstance();

        $providers = static::$providers;

        foreach ($providers as $key => &$provider) {
            if (
                array_key_exists('enabled', $provider) &&
                !(is_callable($enabled = $provider['enabled']) ? $container->call($enabled) : $enabled)
            ) {
                unset($providers[$key]);
                continue;
            }

            if (array_key_exists('button_image', $provider) && is_callable($buttonImage = $provider['button_image']))
                $provider['button_image'] = $container->call($buttonImage);
        }

        return $providers;
    }

    public static function getProvider(string $identifier): ?array
    {
        return static::getProviders()[$identifier] ?? null;
    }

    /**
     * Returns the primary authentication provider key or "any".
     */
    public function getPrimaryProviderKey(): string
    {
        $provider = Setting::getByCategory('general')
            ->get('primary_auth_provider', 'steam');

        if (!array_key_exists($provider, $this->getProviders()))
            return 'any';

        return $provider;
    }
}
