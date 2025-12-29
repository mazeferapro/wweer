<?php

namespace App\Foundation\Exceptions;

use Illuminate\Contracts\Debug\ExceptionHandler as ExceptionHandlerContract;
use Psr\Http\Message\ResponseInterface;
use Symfony\Component\Console\Application;
use Throwable;

class Handler implements ExceptionHandlerContract
{
    public function report(Throwable $e): void
    {
        throw $e;
    }

    public function shouldReport(Throwable $e): bool
    {
        return false;
    }

    public function render($request, Throwable $e): ResponseInterface
    {
        throw $e;
    }

    public function renderForConsole($output, Throwable $e): void
    {
        (new Application())->renderThrowable($e, $output);
    }
}
