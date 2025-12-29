<?php

namespace App\Controllers;

use App\Services\Auth;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Slim\Views\Twig;

/**
 * @property-read Auth $auth
 * @property-read Twig $view
 */
abstract class Controller
{
    protected $container;

    public function __construct(ContainerInterface $container)
    {
        $this->container = $container;
    }

    public function __get($property)
    {
        if ($this->container->{$property}) {
            return $this->container->{$property};
        }
    }

    /**
     * Render frontend components with props.
     */
    public function renderComponents(ResponseInterface $response, string $pageTitle, array $components, array $scripts = null, array $includes = null, string $baseTemplate = 'templates/app.twig'): ResponseInterface
    {
        return $this->view->render($response, 'components.twig', [
            'title' => $pageTitle,
            'components' => $components,
            'scripts' => $scripts,
            'includes' => $includes,
            'baseTemplate' => $baseTemplate,
        ]);
    }

    /**
     * Assigns cache-related headers to the given response object.
     */
    public function setCacheMaxAge(ResponseInterface $response, int $maxAgeSeconds = 86400): ResponseInterface
    {
        header_remove('Cache-Control');
        header_remove('Pragma');

        $expires = gmdate('D, d M Y H:i:s', time() + $maxAgeSeconds) . ' GMT';

        return $response
            ->withHeader('Cache-Control', "public, max-age=$maxAgeSeconds")
            ->withHeader('Expires', $expires);
    }
}
