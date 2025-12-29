<?php

namespace App\Controllers;

use App\Http\Resources\ServerResource;
use App\Models\Feature;
use App\Models\Server;
use App\Models\Setting;
use App\Models\StaffMember;
use App\Models\User;
use Carbon\Carbon;
use GuzzleHttp\Client;
use Illuminate\Container\Container;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use Slim\Http\Response;
use Slim\Routing\RouteContext;

class HomeController extends Controller
{
    /**
     * Return the landing page or redirect depending on settings.
     */
    public function index(ServerRequestInterface $request, Response $response): ResponseInterface
    {
        if (!Setting::getByCategory('general')->get('home_enabled', false)) {
            $redirectCandidates = [
                'store_enabled' => 'store_servers',
                'ban_list_visibility' => 'bans',
                'user_list_visibility' => 'users',
            ];

            foreach ($redirectCandidates as $setting => $pageName) {
                if (!in_array(Setting::getByCategory('general')->get($setting), ['1', 'public']))
                    continue;

                $routeParser = RouteContext::fromRequest($request)->getRouteParser();
                return $response->withRedirect($routeParser->urlFor($pageName));
            }
        }

        return static::landing($request, $response);
    }

    public function landing(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $parallaxBackground = ['url' => Setting::getByCategory('landing')->get('parallax_background')];

        if (!empty($parallaxBackground['url'])) {
            $path = filter_var($parallaxBackground['url'], FILTER_VALIDATE_URL) ? parse_url($parallaxBackground['url'])['path'] : $parallaxBackground['url'];
            $extension = pathinfo($path, PATHINFO_EXTENSION);
            $parallaxBackground['media_type'] = in_array($extension, ['mp4', 'webm']) ? "video/$extension" : "image/$extension";
        }

        if (Setting::getByCategory('landing')->get('display_community', false)) {
            $community = $this->cache->get('community');

            if (empty($community)) {
                $community = [
                    'monthly_players' => [
                        'icon' => 'fas fa-user-clock',
                        'value' => User::whereBetween('last_played', [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()])->count(),
                    ],
                    'total_players' => [
                        'icon' => 'fas fa-gamepad',
                        'value' => User::whereNotNull('last_played')->count()
                    ],
                    'registered_users' => [
                        'icon' => 'fas fa-users',
                        'value' => User::whereNotNull('last_online')->count(),
                    ],
                ];

                $steamGroupCustomUrl = Setting::getByCategory('landing')->get('steam_group_custom_url');

                if (!empty($steamGroupCustomUrl)) {
                    try {
                        $steamGroupUrl = "https://steamcommunity.com/groups/$steamGroupCustomUrl";
                        $res = (new Client())->get("$steamGroupUrl/memberslistxml?xml=1");

                        $useErrors = \libxml_use_internal_errors(true);
                        $xml = \simplexml_load_string($res->getBody());
                        \libxml_clear_errors();
                        \libxml_use_internal_errors($useErrors);

                        if ($xml && property_exists($xml, 'memberCount'))
                            $community['steam_group_members'] = [
                                'icon' => 'fab fa-steam',
                                'value' => (int) $xml->memberCount,
                                'url' => $steamGroupUrl,
                            ];
                    } catch (\Exception $exception) {
                        Container::getInstance()->get(LoggerInterface::class)->error('Failed to fetch Steam group members', ['exception' => $exception]);
                    }
                }

                $this->cache->put('community', $community, 300);
            }

            $this->view->getEnvironment()->addGlobal('community', $community);
        }

        return $this->view->render($response, 'landing.twig', [
            'parallax_background' => $parallaxBackground,
            'servers' => ServerResource::collection($servers = Server::visible()->featured()->orderBy('order', 'asc')->get())->toJson(),
            'servers_query_individually' => !$servers->every->hasQueryResultsCached(),
            'features' => Feature::orderBy('order', 'asc')->get()->toArray(),
            'staff_members' => StaffMember::with(['user.role', 'serverRelationship'])
                ->orderBy('order', 'asc')->get()->toArray(),
        ]);
    }
}
