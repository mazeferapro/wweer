<?php

namespace App\Middleware;

use App\Models\NavbarLink;
use App\Models\Setting;
use App\Models\StoreSale;
use App\Services\Auth;
use App\Services\Database\Migrator;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Support\Collection;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Views\Twig;
use Twig\TwigFilter;

/**
 * Handles adding globals and filters used by most views.
 */
class ViewMiddleware extends Middleware
{
    protected Application $app;
    protected Auth $auth;
    protected Migrator $migrator;
    protected Translator $translator;
    protected Twig $view;

    protected string $langHash;
    protected Collection $navbarLinks;

    public function __construct(
        Application $app,
        Auth $auth,
        Migrator $migrator,
        Translator $translator,
        Twig $view
    ) {
        $this->app = $app;
        $this->auth = $auth;
        $this->migrator = $migrator;
        $this->translator = $translator;
        $this->view = $view;

        $this->langHash = $app->has($key = 'lang') ?
            $app->get($key)['hash'] ?? 0 : 0;

        $this->navbarLinks = new Collection();
    }

    public function __invoke(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $coreVersionHash = crc32(\CORE_VERSION);
        $environment = $this->view->getEnvironment();

        $environment->addGlobal('core_name', \CORE_NAME);

        if (
            $this->app->isDownForMaintenance() ||
            !$this->migrator->hasPendingMigrations()
        ) {
            $settings = Setting::categorized();
            $environment->addGlobal('settings', $settings);

            $environment->addFilter(new TwigFilter('lang', function ($key, ...$replace) {
                return $this->translator->get($key, $replace);
            }));

            /**
             * Don't add the rest for API routes. The above may be required for error/maintenance views.
             */
            if (str_contains($request->getUri()->getPath(), '/api/'))
                return $handler->handle($request);

            $appearanceSettings = $settings->get('appearance');
            $environment->addGlobal('dynamic_css_hash', crc32($coreVersionHash . serialize($appearanceSettings)));
            $environment->addGlobal('favicon_fallback', '/img/ember.ico');

            $environment->addGlobal('store_active_sale', StoreSale::active()->first());

            $environment->addGlobal('navbar_links', $this->decorateNavbarLinks(array_merge(
                $this->getNavbarLinks()->toArray(),
                NavbarLink::orderBy('order')->get()->toArray()
            )));

            if ($this->auth->isAdmin())
                $environment->addGlobal('admin_links', $this->getAdminLinks());
        }

        $environment->addGlobal('auth', $this->auth);

        /**
         * Hashes for cache busting.
         */
        $environment->addGlobal('core_version_hash', $coreVersionHash);
        $environment->addGlobal('lang_hash', $coreVersionHash . $this->langHash);

        return $handler->handle($request);
    }

    protected function getAdminLinks(): array
    {
        $adminLinks = [
            ['name' => 'General', 'url' => '/admin/general', 'icon' => 'fas fa-cogs', 'permission' => 'general_settings_manage'],
            ['name' => 'Appearance', 'url' => '/admin/appearance', 'icon' => 'fas fa-paint-roller', 'permission' => 'appearance_manage'],
            ['name' => 'Landing page', 'url' => '/admin/landing', 'icon' => 'fas fa-home', 'permission' => 'landing_manage'],
        ];

        if (Setting::getByCategory('general')->get('ban_list_visibility') === 'hidden')
            $adminLinks[] = ['name' => 'Bans', 'url' => '/admin/bans', 'icon' => 'fas fa-ban', 'permission' => 'bans_manage'];

        if (Setting::getByCategory('general')->get('user_list_visibility', 'hidden') === 'hidden')
            $adminLinks[] = ['name' => 'Users', 'url' => '/admin/users', 'icon' => 'fas fa-users'];

        $adminLinks = array_merge($adminLinks, [
            ['name' => 'Roles', 'url' => '/admin/roles', 'icon' => 'fas fa-users-cog', 'permission' => 'roles_manage'],
            ['name' => 'Servers', 'url' => '/admin/servers', 'icon' => 'fas fa-server', 'permission' => 'servers_manage'],
            ['name' => 'Localization', 'url' => '/admin/localization', 'icon' => 'fas fa-language', 'permission' => 'localization_manage'],
            ['name' => 'Webhooks', 'url' => '/admin/webhooks', 'icon' => 'fas fa-circle-nodes', 'permission' => 'webhooks_manage'],
        ]);

        $adminLinks = array_merge(
            $adminLinks,
            $this->getNavbarLinks(true)->toArray()
        );

        $adminLinks = array_filter(
            $adminLinks,
            fn ($link) => !array_key_exists('permission', $link) ||
                $this->auth->hasPermission($link['permission'])
        );

        return array_values($adminLinks);
    }

    public function addNavbarLink(array $link): void
    {
        $this->navbarLinks->push(array_merge(['localize' => true], $link));
    }

    protected function getNavbarLinks(bool $admin = false): Collection
    {
        return $this->navbarLinks
            ->filter(static fn ($link) => $admin === ($link['admin_dropdown'] ?? false));
    }

    protected function decorateNavbarLinks(array $links): array
    {
        return array_map(function ($link) {
            if (str_contains($link['url'] ?? '', '//'))
                $link['external'] = true;

            if (!empty($nested =& $link['nested_links'] ?? null))
                $nested = $this->decorateNavbarLinks($nested);

            return $link;
        }, $links);
    }
}
