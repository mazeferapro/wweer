<?php

namespace App\Controllers;

use App\Models\Notification;
use App\Models\Setting;
use App\Models\WebPushSubscription;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Http\Response;
use Slim\Http\ServerRequest;

class NotificationController extends Controller
{
    public function index(ServerRequestInterface $request, Response $response, array $args): ResponseInterface
    {
        $params = $request->getQueryParams();
        $data = $this->auth->user()->notifications()->orderBy('timestamp', 'DESC')
            ->paginate($params['perPage'] ?? 20, ['*'], 'page', $params['targetPage'] ?? 1);
        $data->getCollection()->map->append(['message', 'url']);
        return $response->withJSON($data);
    }

    public function read(ServerRequest $request, Response $response): ResponseInterface
    {
        $nid = $request->getParam('nid');
        $notifications = $this->auth->user()->notifications();
        if (isset($nid))
            $notifications = $notifications->where('nid', $nid);
        $notifications->update(['read' => 1]);
        return $response->withJSON(['success' => true]);
    }

    public function show(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        if (Setting::getByCategory('general')->get('web_push_enabled', false))
            $keys = Notification::getVapidKeys();

        return $this->view->render($response, 'notifications.twig', [
            'vapidPublicKey' => $keys->publicKey ?? null,
        ]);
    }

    public function subscribe(ServerRequestInterface $request, Response $response): ResponseInterface
    {
        $params = $request->getParsedBody();

        $subscription = WebPushSubscription::firstOrCreate([
            'user_id' => $this->auth->id(),
            'session_id' => $this->auth->sessionId(),
            'endpoint' => $params['endpoint'],
            'auth' => $params['auth'],
            'p256dh' => $params['p256dh']
        ]);

        return $response->withJSON(['success' => $subscription->exists()]);
    }

    public function unsubscribe(ServerRequest $request, Response $response): ResponseInterface
    {
        $deleted = WebPushSubscription::where([
            'user_id' => $this->auth->id(),
            'endpoint' => $request->getParam('endpoint')
        ])->delete();

        return $response->withJSON(['success' => $deleted]);
    }
}
