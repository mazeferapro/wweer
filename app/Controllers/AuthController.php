<?php

namespace App\Controllers;

use App\Controllers\Controller;
use App\Exceptions\Auth\{
    AuthenticationException,
    AuthException,
};
use App\Models\User;
use App\Services\Auth;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\UriInterface;
use Slim\Exception\HttpBadRequestException;
use Slim\Exception\HttpException;
use Slim\Exception\HttpForbiddenException;
use Slim\Http\Response;
use Slim\Http\ServerRequest;
use Slim\Routing\RouteContext;

class AuthController extends Controller
{
    protected ConfigRepository $config;

    public function __construct(ContainerInterface $container, ConfigRepository $config)
    {
        parent::__construct($container);
        $this->config = $config;
    }

    public function show(ServerRequest $request, Response $response): ResponseInterface
    {
        $params = $request->getParams();
        $routeParser = RouteContext::fromRequest($request)->getRouteParser();

        $primaryProvider = $this->auth->getPrimaryProviderKey();
        if ($primaryProvider !== 'any')
            return $response->withRedirect(
                $routeParser->urlFor(
                    'auth_provider',
                    ['provider' => $primaryProvider],
                    ['redirect' => $params['redirect'] ?? null]
                )
            );

        return $this->view->render($response, 'auth.twig', [
            'auth_providers' => Auth::getAuthenticatableProviders(),
            'redirect' => $params['redirect'] ?? null,
        ]);
    }

    public function authenticate(ServerRequest $request, Response $response, array $args): ResponseInterface
    {
        $params = $request->getParams();
        $routeParser = RouteContext::fromRequest($request)->getRouteParser();

        if (!$this->auth->startOrRegenerateSession())
            throw new AuthException('Failed to start or regenerate session.');

        if (isset($params['redirect']))
            $this->setRedirectUrl($params['redirect']);

        $primaryProvider = $this->auth->getPrimaryProviderKey();

        if (
            !$this->auth->check() &&
            $primaryProvider !== 'any' &&
            $args['provider'] !== $primaryProvider
        )
            return $response->withRedirect($routeParser->urlFor('auth_provider', ['provider' => $primaryProvider]));

        try {
            $this->auth->authenticate($args['provider'], [
                'callback' => $this->getCallbackUrl($request->getUri()),
            ]);
        } catch (AuthException $exception) {
            throw (new HttpBadRequestException($request, $exception->getMessage(), $exception))
                ->setDescription($exception->getMessage());
        } catch (AuthenticationException $exception) {
            throw (new HttpException($request, $exception->getMessage(), $exception->getStatusCode(), $exception))
                ->setTitle('authentication_failed_title')
                ->setDescription($exception->getMessage());
        }

        return $response->withRedirect(
            $this->consumeRedirectUrl() ??
                $routeParser->urlFor('user', ['id' => $this->auth->id()])
        );
    }

    protected function getCallbackUrl(UriInterface $requestUri): string
    {
        return (string) $requestUri->withQuery('');
    }

    protected function setRedirectUrl(string $url): void
    {
        $_SESSION['auth_redirect'] = $url;
    }

    protected function consumeRedirectUrl(): ?string
    {
        $url = $_SESSION['auth_redirect'] ?? null;
        unset($_SESSION['auth_redirect']);
        return $url;
    }

    public function logout(ServerRequest $request, Response $response): ResponseInterface
    {
        $this->auth->logout();

        return $response->withRedirect(
            $request->getParam('redirect') ??
                RouteContext::fromRequest($request)->getRouteParser()->urlFor('landing')
        );
    }

    public function impersonate(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        if (!$this->auth->isSuperAdmin() || $this->auth->isImpersonator())
            throw new HttpForbiddenException($request);

        $this->auth->impersonateId($args['id']);
        return $response->withStatus(204);
    }

    public function unimpersonate(ServerRequest $request, Response $response): ResponseInterface
    {
        $this->auth->unimpersonate();
        return $response->withRedirect($request->getParam('redirect') ?? RouteContext::fromRequest($request)->getRouteParser()->urlFor('user', ['id' => $this->auth->id()]));
    }

    public function unlink(ServerRequest $request, Response $response, array $args): ResponseInterface
    {
        $user = User::findOrFail($args['id']);

        try {
            $this->auth->unlink($user, $args['provider']);
        } catch (AuthException $exception) {
            throw (new HttpBadRequestException($request, $exception->getMessage(), $exception))
                ->setDescription($exception->getMessage());
        }

        return $response->withStatus(204);
    }
}
