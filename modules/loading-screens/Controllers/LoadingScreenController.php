<?php

namespace Modules\LoadingScreens\Controllers;

use App\Controllers\ApiResourceController;
use App\Services\Appearance;
use Illuminate\Database\Capsule\Manager;
use Modules\LoadingScreens\Models\LoadingScreen;
use Modules\LoadingScreens\Models\LoadingScreenUser;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Exception\HttpBadRequestException;
use Slim\Http\Response;
use Slim\Http\ServerRequest;
use Twig\Environment;

class LoadingScreenController extends ApiResourceController
{
    public function __construct(ContainerInterface $container)
    {
        parent::__construct($container);

        $this->model = LoadingScreen::class;
    }

    public function index(ServerRequestInterface $request, Response $response, array $args): ResponseInterface
    {
        return $response->withJSON(['data' => $this->model::get()]);
    }

    public function show(ServerRequest $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $steamid = $request->getParam('steamid');

        if (!preg_match('/7656119[0-9]{10}/i', $steamid ?? ''))
            throw (new HttpBadRequestException($request))->setDescription('Invalid SteamID.');

        $loadingScreen = $this->model::find($args['id']);
        $user = LoadingScreenUser::firstOrNewBySteamAccount($steamid);

        if ($loadingScreen->db_username != null && $loadingScreen->db_password != null) {
            $db = [
                'driver' => 'mysql',
                'host' => $loadingScreen->db_host ?? '127.0.0.1',
                'port' => $loadingScreen->db_port ?? 3306,
                'username' => $loadingScreen->db_username,
                'password' => $loadingScreen->db_password
            ];

            $dbData = [];

            if ($loadingScreen->db_darkrp_database) {
                $this->container->get(Manager::class)->addConnection(array_merge($db, ['database' => $loadingScreen->db_darkrp_database]), 'darkrp');
                $dbData['darkrp'] = $user->darkRpPlayer;
            }

            if ($loadingScreen->db_pointshop_database) {
                $this->container->get(Manager::class)->addConnection(array_merge($db, ['database' => $loadingScreen->db_pointshop_database]), 'pointshop');
                $dbData['pointshop'] = $user->pointshopPlayer;
            }

            if ($loadingScreen->db_pointshop2_database) {
                $this->container->get(Manager::class)->addConnection(array_merge($db, ['database' => $loadingScreen->db_pointshop2_database]), 'pointshop2');
                $dbData['pointshop2'] = $user->pointshop2_wallet;
            }
        }

        static::disableEffects($this->view->getEnvironment());

        return $this->view->render($response, 'loading.twig', [
            'appearance' => Appearance::get(),
            'db_data' => $dbData ?? null,
            'loadingscreen' => $loadingScreen->toArray(),
            'user' => $user,
        ]);
    }

    protected static function disableEffects(Environment $environment)
    {
        $settings = $environment->getGlobals()['settings'] ?? null;

        if (!(isset($settings) && ($appearance = $settings->get('appearance')) !== null))
            return;

        $appearance
            ->put('modifier_seasonal_winter', false);
    }

    public function admin(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return $this->view->render($response, 'admin/loadingscreens.twig', [
            'loadingscreens' => LoadingScreen::get()->toArray(),
        ]);
    }
}
