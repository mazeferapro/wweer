<?php

namespace App\Services;

use Psr\Http\Message\ServerRequestInterface;

class Request
{
    /**
     * Returns whether the request explicitly accepts JSON responses.
     */
    public static function acceptsJson(ServerRequestInterface $request): bool
    {
        return in_array('application/json', array_map('trim', array_map(
            static fn ($weightedType) => explode(';', $weightedType)[0],
            explode(',', $request->getHeaderLine('Accept'))
        )));
    }
}
