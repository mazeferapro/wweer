<?php

namespace App\Middleware;

use App\Models\Server;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Exception\HttpUnauthorizedException;
use Throwable;

class ServerTokenMiddleware extends Middleware
{
    public function __invoke(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $authHeader = $request->getHeader('Authorization');

        if (count($authHeader) < 1)
            throw (new HttpUnauthorizedException($request))
                ->setDescription('authorization_header_not_present_description');

        $bearerToken = str_ireplace('Bearer ', '', $authHeader[0]);

        /** @var ?Server */
        $server = Server::whereRaw('BINARY `token`= ?', [$bearerToken])->first();

        if ($server === null)
            throw (new HttpUnauthorizedException($request))
                ->setDescription('bearer_token_invalid_description');

        if ($server->token_restrict_address) {
            $requiredIp = $server->resolveIpAddress();
            $remoteIp = $request->getAttribute('ip_address');

            if (empty($requiredIp) || $requiredIp !== $remoteIp)
                throw (new HttpUnauthorizedException($request))
                    ->setDescription('address_restricted_description');
        }

        $request = $request->withAttribute('server', $server);

        try {
            return $handler->handle($request);
        } catch (Throwable $throwable) {
            throw $throwable;
        } finally {
            $server->touchToken();
        }
    }
}
