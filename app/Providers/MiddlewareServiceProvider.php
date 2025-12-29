<?php

namespace App\Providers;

use Ahc\Jwt\JWTException;
use App\Middleware\{
    ForwardedUriMiddleware,
    LastOnlineMiddleware,
    MaintenanceMiddleware,
    PartialTemplateMiddleware,
    RequestBindingMiddleware,
    TrailingSlashMiddleware,
    UpdaterMiddleware,
    ViewMiddleware,
};
use App\Services\Database\Migrator;
use App\Services\Modules\Manager as ModuleManager;
use App\Services\Request;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use RKA\Middleware\IpAddress as IpAddressMiddleware;
use Slim\App as SlimApp;
use Slim\Exception\{
    HttpBadRequestException,
    HttpException,
    HttpForbiddenException,
    HttpInternalServerErrorException,
    HttpMethodNotAllowedException,
    HttpNotFoundException,
    HttpUnauthorizedException,
};
use Slim\Http\Response;
use Slim\Middleware\ContentLengthMiddleware;
use Slim\Middleware\ErrorMiddleware;
use Slim\Views\TwigMiddleware;
use Throwable;
use Whoops\Handler\JsonResponseHandler;
use Whoops\Handler\PrettyPageHandler;
use Whoops\Run;

class MiddlewareServiceProvider extends BaseServiceProvider
{
    public function boot(): void
    {
        $provider = $this->app->getProvider(ModuleBootstrapServiceProvider::class);
        if ($provider instanceof ModuleBootstrapServiceProvider)
            $provider->booted(fn () => $this->app->call([$this, 'addMiddleware']));
    }

    public function addMiddleware(SlimApp $slimApp, Migrator $migrator): void
    {
        $slimApp->add(new RequestBindingMiddleware($this->app));

        $this->app->singleton(PartialTemplateMiddleware::class);
        $slimApp->add(PartialTemplateMiddleware::class);

        if (!$migrator->hasPendingMigrations())
            $slimApp->add(new LastOnlineMiddleware($this->app));
        else if (!$this->app->isDownForMaintenance())
            $slimApp->add(new UpdaterMiddleware($this->app));

        $slimApp->addRoutingMiddleware();

        $slimApp->add(new MaintenanceMiddleware($this->app));

        $slimApp->add(ViewMiddleware::class);
        $slimApp->add(TwigMiddleware::createFromContainer($slimApp));

        $this->addErrorMiddleware($slimApp);

        if ($this->app->environment() === 'production')
            $slimApp->add(new ContentLengthMiddleware());

        $slimApp->add(new TrailingSlashMiddleware($this->app));

        $slimApp->add(ForwardedUriMiddleware::class);
    }

    public function register(): void
    {
        $config = $this->app->get(ConfigRepository::class);

        $this->registerTrustedProxyMiddleware($config);
    }

    protected static function errorResponse(int $statusCode, string $title = null, string $description = null, ServerRequestInterface $request, ContainerInterface $container): ResponseInterface
    {
        /** @var Response */
        $response = $container->get(Response::class);
        $response = $response->withStatus($statusCode);

        /** @var Translator */
        $translator = $container->get(Translator::class);
        $title = $translator->get($title);
        $description = $translator->get($description);

        if (Request::acceptsJson($request))
            return $response->withJSON(['error' => [
                'status' => $statusCode,
                'title' => $title,
                'message' => $description,
            ]]);

        return $container->get('view')->render($response, 'error.twig', ['error' => [
            'code' => $statusCode,
            'title' => $title,
            'description' => $description,
        ]]);
    }

    protected function addErrorMiddleware(SlimApp $slimApp)
    {
        $developmentMode = $this->app->environment() === 'development';

        $errorMiddleware = $slimApp->addErrorMiddleware($developmentMode, true, true, $this->app->get(LoggerInterface::class));

        $errorMiddleware->setErrorHandler([
            HttpBadRequestException::class,
            HttpException::class,
            HttpForbiddenException::class,
            HttpMethodNotAllowedException::class,
            HttpNotFoundException::class,
            HttpUnauthorizedException::class,
        ], fn (ServerRequestInterface $request, HttpException $exception)
        => self::errorResponse($exception->getCode(), $exception->getTitle(), $exception->getDescription(), $request, $this->{ContainerInterface::class}));

        $errorMiddleware->setErrorHandler(ModelNotFoundException::class, fn (ServerRequestInterface $request, Throwable $exception)
        => self::errorResponse(404, '404 Not Found', $exception->getMessage(), $request, $this->{ContainerInterface::class}));

        $errorMiddleware->setErrorHandler(JWTException::class, fn (ServerRequestInterface $request, Throwable $exception)
        => self::errorResponse(400, '400 Bad Request', $exception->getMessage(), $request, $this->{ContainerInterface::class}));

        if ($developmentMode) {
            $errorMiddleware->setDefaultErrorHandler(function (ServerRequestInterface $request, Throwable $exception, bool $displayErrorDetails) {
                $whoops = new Run;
                $whoops->allowQuit(false);
                $whoops->writeToOutput(false);

                if (Request::acceptsJson($request)) {
                    $handler = new JsonResponseHandler;
                } else {
                    $handler = new PrettyPageHandler;
                    $handler->addDataTable(\CORE_NAME, [
                        'Core version' => \CORE_VERSION,
                        'Module versions' => $this->get(ModuleManager::class)->getModules()
                            ->map(static fn ($module) => $module->getVersion())->toArray(),
                    ]);
                    $handler->hideSuperglobalKey('_COOKIE', session_name());
                    foreach (array_keys($_ENV) as $key)
                        if ($key !== 'PHP_VERSION')
                            $handler->hideSuperglobalKey('_ENV', $key);
                }

                $whoops->pushHandler($handler);
                $html = $whoops->handleException($exception);
                return $this->response->withStatus(500)->write($html);
            });
        } else {
            $handlerClosure = function (ServerRequestInterface $request, Throwable $exception, bool $displayErrorDetails, bool $logErrors) {
                if ($logErrors) $this->logger->error('Uncaught Throwable', ['exception' => $exception]);

                $description = 'The request cannot be fulfilled due to an internal error or misconfiguration.';
                return self::errorResponse(500, '500 Internal Server Error', $description, $request, $this->{ContainerInterface::class});
            };

            $errorMiddleware->setDefaultErrorHandler($handlerClosure)
                ->setErrorHandler(HttpInternalServerErrorException::class, $handlerClosure);
        }

        $this->app->instance(ErrorMiddleware::class, $errorMiddleware);
    }

    protected function registerTrustedProxyMiddleware(ConfigRepository $config)
    {
        $this->app->singleton(ForwardedUriMiddleware::class, static function () use ($config) {
            $trustedProxies = $config->get('trusted_proxies', []);

            return new ForwardedUriMiddleware($trustedProxies);
        });

        $this->app->singleton(IpAddressMiddleware::class, static function () use ($config) {
            $trustedProxies = $config->get('trusted_proxies');
            $checkProxyHeaders = !empty($trustedProxies);

            return new IpAddressMiddleware($checkProxyHeaders, $trustedProxies);
        });
    }
}
