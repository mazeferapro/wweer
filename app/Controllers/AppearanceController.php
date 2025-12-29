<?php

namespace App\Controllers;

use App\Models\Setting;
use App\Services\Appearance;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

class AppearanceController extends Controller
{
    public function settings(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return $this->renderComponents($response, 'Admin - Appearance', [
            'appearance-settings' => [
                'appearance' => Appearance::get(),
                'initial-settings' => Setting::getByCategory('appearance'),
            ],
        ], [
            ['url' => AdminController::ACE_SCRIPT_URL],
        ]);
    }

    public function stylesheet(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $response = $this->view
            ->render($response, 'css.twig', [
                'appearance' => Appearance::get(),
            ])
            ->withHeader('Content-Type', 'text/css');

        $response = $this->setCacheMaxAge($response);

        return $response;
    }
}
