<?php

namespace App\Middleware;

use DOMDocument;
use DOMXPath;
use Illuminate\Contracts\Container\Container;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Routing\RouteContext;
use Slim\Views\Twig;

/**
 * Writes partial templates to the response body dynamically.
 */
class PartialTemplateMiddleware extends Middleware
{
    /** @var Container */
    protected $container;

    protected $partials = [];

    public function addPartial(array $partial): void
    {
        foreach ((array) $partial['route'] as $route) {
            if (!array_key_exists($route, $this->partials))
                $this->partials[$route] = [];
            $this->partials[$route][] = $partial;
        }
    }

    public function __invoke(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $response = $handler->handle($request);

        if (empty($this->partials))
            return $response;

        $route = RouteContext::fromRequest($request)->getRoute();
        $document = null;

        foreach ($this->partials[$route->getName()] ?? [] as $partial) {
            if ($document === null) {
                $body = (string) $response->getBody();

                if (empty($body))
                    return $response;

                $document = new DOMDocument();

                $useErrors = \libxml_use_internal_errors(true);
                $document->loadHTML($body);
                \libxml_clear_errors();
                \libxml_use_internal_errors($useErrors);
            }

            $xpath = new DOMXPath($document);
            $targetNode = $xpath->query($partial['xpath'])->item(0);

            if ($targetNode === null)
                continue;

            if (isset($partial['template'])) {
                /** @var Twig */
                $view = $this->container->get('view');

                if (isset($partial['data']))
                    $data = (array) (is_callable($partial['data']) ?
                        $this->container->call($partial['data'], ['request' => $request]) :
                        $partial['data']);

                $templateXml = $view->fetch($partial['template'], $data ?? []);
            } else if (isset($partial['html'])) {
                $templateXml = (is_callable($partial['html']) ? $this->container->call($partial['html']) : $partial['html']);
            } else {
                continue;
            }

            $templateNode = $document->createDocumentFragment();
            $templateNode->appendXML($templateXml);

            $targetNode->parentNode->insertBefore($templateNode, ($partial['prepend'] ?? false) ? $targetNode : $targetNode->nextSibling);
        }

        if ($document !== null) {
            /** @var StreamFactoryInterface */
            $streamFactory = $this->container->get(StreamFactoryInterface::class);

            $response = $response->withBody($streamFactory->createStream($document->saveHTML()));
        }

        return $response;
    }
}
