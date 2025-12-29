<?php

namespace App\Providers;

use App\Models\Setting;
use App\Services\Database\Migrator;
use App\Services\Translator;
use Carbon\Carbon;
use Illuminate\Contracts\Translation\Translator as TranslatorContract;
use Slim\Views\Twig;
use Symfony\Contracts\Translation\TranslatorInterface;

class TranslationServiceProvider extends BaseServiceProvider
{
    public function boot(): void
    {
        $provider = $this->app->getProvider(ModuleBootstrapServiceProvider::class);
        if ($provider instanceof ModuleBootstrapServiceProvider)
            $provider->booted(fn () => $this->app->call([$this, 'deferredBoot']));
    }

    public function deferredBoot(Translator $translator, Migrator $migrator): void
    {
        $hasPendingMigrations = $migrator->hasPendingMigrations();

        if (!$hasPendingMigrations) {
            $translator->setLocale(Setting::getByCategory('localization')->get('locale', $translator->getLocale()));
            $this->callAfterResolving('view', static fn (Twig $view) => $view->getEnvironment()->addGlobal('locale', $translator->getLocale()));
        }

        $this->app->singleton('lang', function () use ($translator, $hasPendingMigrations) {
            $translations = $this->app->cache->get('lang');

            if ($translations === null) {
                $translations = array_merge($hasPendingMigrations ? $translator->allWithoutCategories() : $translator->allWithOverrides(), [
                    'active' => $translator->getLocale(),
                    'hash' => $hasPendingMigrations ? 0 : $translator->getHash(),
                ]);

                $this->app->cache->put('lang', $translations);
            }

            return $translations;
        });

        /** @var \Symfony\Component\Translation\TranslatorInterface $translator */
        Carbon::setTranslator($translator);
    }

    public function register(): void
    {
        $this->app->singleton(Translator::class, Translator::class);
        $this->app->alias(Translator::class, 'translator');
        $this->app->alias('translator', TranslatorContract::class);
        $this->app->alias('translator', TranslatorInterface::class);
    }
}
