<?php

namespace App\Controllers;

use App\Controllers\Traits\FiltersQueries;
use App\Controllers\Traits\OrdersQueries;
use App\Controllers\Traits\PaginatesQueries;
use App\Http\Resources\UserResource;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Services\Auth;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\AbstractPaginator;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Exception\HttpBadRequestException;
use Slim\Http\Response;

class UserController extends Controller
{
    use FiltersQueries;
    use OrdersQueries;
    use PaginatesQueries;

    protected ConfigRepository $config;
    protected Translator $translator;

    protected static $profileTabs = [];

    public function __construct(Container $container, ConfigRepository $config, Translator $translator)
    {
        parent::__construct($container);

        $this->config = $config;
        $this->translator = $translator;

        $this->allowedFilters = [
            'id',
            'name',
            'roles' => [
                'rid',
                'name',
            ],
        ];

        $this->allowedOrderAttributes = [
            'created',
            'last_online',
            'last_played',
        ];
    }

    public function index(ServerRequestInterface $request, Response $response): ResponseInterface
    {
        if (
            Setting::getByCategory('general')->get('user_list_visibility', 'hidden') === 'hidden' &&
            !$this->auth->isAdmin()
        )
            throw new \Slim\Exception\HttpForbiddenException($request);

        $users = $this->applyFilters(
            User::with('roles'),
            $request
        );

        $externalAccountFilterCallback =
            static fn (Builder $query, string $column, string $operator, $value) => $query
                ->externalAccountLinked($column, $value);

        $this->applyFilters($users, $request, ['external_accounts' => array_keys(Auth::getProviders())], $externalAccountFilterCallback);

        $this->applyOrder($users, $request);

        $users = $this->paginate($users, $request);

        if ($users->isNotEmpty() && $users instanceof AbstractPaginator)
            User::cache($users->getCollection());

        return $response->withJSON(
            UserResource::collection($users)
        );
    }

    public function list(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return $this->view->render($response, 'users/index.twig', [
            'roles' => Role::orderBy('order')->get(),
        ]);
    }

    public function show(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $user = User::with('roles');

        if (isset($args['id']))
            $user = $user->where(['id' => $args['id']]);
        else if (isset($args['steamid']))
            $user = $user->externalAccountLinked('steam', $args['steamid']);

        $user = $user->firstOrFail();
        /** @var User $user */

        if ($user->isBannedFromWeb())
            $user->roles->push(Role::getBannedPseudoRole());

        if ($this->auth->isAdmin())
            $this->view->getEnvironment()->addGlobal(
                'canImpersonate',
                $this->auth->isSuperAdmin() &&
                    !$this->auth->isImpersonator() &&
                    $this->auth->id() != $user->id
            );

        if ($this->auth->hasPermission('roles_manage_user')) {
            $this->view->getEnvironment()->addGlobal('roles', Role::orderBy('order', 'ASC')->get());
            $this->view->getEnvironment()->addGlobal('user_roles_auth', [
                'isSuperAdmin' => $this->auth->isSuperAdmin(),
                'permissions' => $this->auth->user()->getPermissions(),
                'role' => $this->auth->user()->role()->first(['order'])
            ]);
        }

        if (
            ($isAuthUser = $user->id == $this->auth->id()) ||
            $this->auth->isAdmin()
        ) {
            $authProviders = Auth::getProviders();

            if ($isAuthUser)
                foreach ($authProviders as &$provider)
                    if (array_key_exists('link_command', $provider) && is_callable($linkCommand = $provider['link_command']))
                        $provider['link_command'] = $this->container->call($linkCommand, ['user' => $user]);
        }

        return $this->view->render($response, 'users/profile.twig', [
            'auth_providers' => $authProviders ?? null,
            'user' => $user,
            'tabs' => $this->getProfileTabs($user),
        ]);
    }

    /**
     * @param array|string $template
     */
    public static function registerProfileTab(string $name, $template, string $icon = ''): void
    {
        static::$profileTabs[] = [
            'name' => $name,
            'link' => [
                'name' => $name,
                'url' => "#{$name}",
                'icon' => $icon,
            ],
            'template' => is_array($template) ? $template : [
                'name' => (string) $template,
            ],
        ];
    }

    protected function getProfileTabs(User $user): array
    {
        $tabs = array_merge(
            [
                [
                    'name' => 'profile',
                    'link' => [
                        'name' => $user->name,
                        'url' => '#profile',
                        'icon' => 'fas fa-user',
                    ],
                    'template' => [
                        'name' => 'users/_profile.twig'
                    ],
                ],
                [
                    'name' => 'settings',
                    'link' => [
                        'name' => 'settings',
                        'url' => '#settings',
                        'icon' => 'fas fa-cog',
                    ],
                    'template' => [
                        'condition' => fn () => $this->auth->id() === $user->id ||
                            $this->auth->isAdmin(),
                        'name' => 'users/_settings.twig'
                    ],
                ],
            ],
            static::$profileTabs
        );

        foreach ($tabs as $key => &$tab) {
            if (is_callable($tab['template']['condition'] ?? null))
                if (!$tab['template']['condition']($this->auth, $user)) {
                    unset($tabs[$key]);
                    continue;
                }

            if (!empty($linkName = &$tab['link']['name']))
                $linkName = $this->translator->get($linkName);

            if (is_callable($tab['template']['data'] ?? null))
                $tab['template']['data'] = $tab['template']['data']($user);
        }

        return array_values($tabs);
    }

    public function merge(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $sourceUserId = $request->getParsedBody()['source_user_id'] ?? null;

        /** @var User */
        $sourceUser = User::findOrFail($sourceUserId);
        $targetUser = User::findOrFail($args['target_user_id'] ?? null);

        if (!$sourceUser->merge($targetUser))
            throw new HttpBadRequestException($request);

        return $response->withStatus(204);
    }
}
