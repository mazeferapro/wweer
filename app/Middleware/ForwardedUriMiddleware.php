<?php

namespace App\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\UriInterface;
use Psr\Http\Server\RequestHandlerInterface;

class ForwardedUriMiddleware extends Middleware
{
    protected array $trustedProxies;

    public function __construct(array $trustedProxies)
    {
        $this->trustedProxies = $trustedProxies;
    }

    public function __invoke(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if ($this->remoteIpIsTrusted($request))
            $request = static::applyForwardedHeadersToUri($request);

        return $handler->handle($request);
    }

    protected function remoteIpIsTrusted(ServerRequestInterface $request): bool
    {
        if (empty($this->trustedProxies))
            return false;

        if (\in_array('*', $this->trustedProxies))
            return true;

        $remoteIp = $request->getServerParams()['REMOTE_ADDR'] ?? null;

        return \in_array($remoteIp, $this->trustedProxies);
    }

    protected static function applyForwardedHeadersToUri(ServerRequestInterface $request): ServerRequestInterface
    {
        $uri = $request->getUri();

        if ($forwarded = $request->getHeaderLine('Forwarded')) {
            for ($i = \count($elements = \explode(',', $forwarded)) - 1; $i >= 0; $i--) {
                foreach (\explode(';', $elements[$i]) as $pair) {
                    [$param, $value] = \explode('=', \strtolower(\trim($pair)), 2) + [1 => null];
                    $value = \trim($value, " \n\r\t\v\0\"");

                    if ($param === 'host') {
                        $uri = static::applyHostAndPort($uri, $value);
                    } elseif ($param === 'proto') {
                        $uri = $uri->withScheme($value);
                    }
                }
            }
        } else {
            if ($host = $request->getHeaderLine('X-Forwarded-Host'))
                $uri = static::applyHostAndPort($uri, static::getFirstValue($host));

            if ($proto = $request->getHeaderLine('X-Forwarded-Proto'))
                $uri = $uri->withScheme(static::getFirstValue($proto));

            if ($port = $request->getHeaderLine('X-Forwarded-Port'))
                $uri = $uri->withPort(static::getFirstValue($port));
        }

        return $request->withUri($uri);
    }

    protected static function applyHostAndPort(UriInterface $uri, string $httpHost): UriInterface
    {
        if (empty($httpHost))
            return $uri;

        if ($httpHost[0] === '[') { // IP-literal [ ":" port ]
            [$host, $port] = \explode(']', $httpHost, 2) + [1 => null];
            $host .= ']';
            if (!empty($port) && $port[0] === ':') $port = \substr($port, 1);
        } else { // ( IPv4address / reg-name ) [ ":" port ]
            [$host, $port] = \explode(':', $httpHost, 2) + [1 => null];
        }

        return $uri->withHost($host)
            ->withPort($port ?: null);
    }

    protected static function getFirstValue(string $headerLine): string
    {
        return \trim(\explode(',', $headerLine, 2)[0]);
    }
}
