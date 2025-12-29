<?php

namespace App\Providers;

use App\Services\HtmlTransformer;
use App\Services\Modules\Manager as ModuleManager;
use Psr\Log\LoggerInterface;
use Slim\Views\Twig;
use Twig\Environment;
use Twig\TwigFilter;
use Twig\TwigFunction;

class ViewServiceProvider extends BaseServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Twig::class, fn () => $this->createView());
        $this->app->alias(Twig::class, 'view');
    }

    protected function createView(): Twig
    {
        $view = Twig::create($this->app->resourcePath('views'), [
            'cache' => $this->app->environment() === 'development' ? false :
                $this->app->storagePath('cache' . \DIRECTORY_SEPARATOR . 'twig'),
        ]);

        $environment = $view->getEnvironment();

        foreach ($this->getFilters() as $filter)
            $environment->addFilter($filter);

        foreach ($this->getFunctions($environment) as $function)
            $environment->addFunction($function);

        return $view;
    }

    /**
     * @return TwigFilter[]
     */
    protected function getFilters(): array
    {
        return [
            new TwigFilter('mix', function ($string) {
                $path = $this->app->basePath('public' . \DIRECTORY_SEPARATOR . 'mix-manifest.json');
                $manifest = json_decode(file_get_contents($path), true);
                return ($manifest["/{$string}"]);
            }),
            new TwigFilter('modulemix', function ($identifier, $asset) {
                $path = $this->app->get(ModuleManager::class)->getModule($identifier)
                    ->getPath('public' . \DIRECTORY_SEPARATOR . 'mix-manifest.json');
                $manifest = json_decode(file_get_contents($path), true);
                $script = str_replace('?', '&', $manifest["{$asset}"]);
                return ("/modules/$identifier?f=" . $script);
            }),
            new TwigFilter('moduleasset', function ($identifier, $asset) {
                return ("/modules/$identifier?f=" . $asset . '&id=' . crc32($this->app->get(ModuleManager::class)->getModule($identifier)->getVersion()));
            }),
            new TwigFilter('safehtml', function ($html): string {
                try {
                    return HtmlTransformer::filter($html);
                } catch (\DOMException $exception) {
                    $logger = $this->app->get(LoggerInterface::class);

                    if ($logger instanceof LoggerInterface)
                        $logger->warning($exception);

                    return '';
                }
            }),
        ];
    }

    /**
     * @return TwigFunction[]
     */
    protected function getFunctions(Environment $environment): array
    {
        return [
            new TwigFunction(
                'template_exists',
                static fn ($name) => $environment->getLoader()->exists($name)
            ),
        ];
    }
}
