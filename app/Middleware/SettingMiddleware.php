<?php

namespace App\Middleware;

use App\Models\Setting;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Exception\HttpNotFoundException;

/**
 * Requires that a database setting matches with the supplied value.
 */
class SettingMiddleware extends Middleware
{
    protected $category;
    protected $setting;
    protected $requiredValue;

    public function __construct(ContainerInterface $container, string $category, string $setting, string $requiredValue = '1')
    {
        parent::__construct($container);
        $this->category = $category;
        $this->setting = $setting;
        $this->requiredValue = $requiredValue;
    }

    public function __invoke(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (Setting::getByCategory($this->category)->get($this->setting) !== $this->requiredValue)
            throw new HttpNotFoundException($request);

        return $handler->handle($request);
    }
}
