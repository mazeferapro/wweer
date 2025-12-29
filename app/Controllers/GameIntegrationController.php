<?php

namespace App\Controllers;

use App\Services\GameIntegration;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Exception\HttpBadRequestException;
use Slim\Exception\HttpInternalServerErrorException;
use Slim\Http\Response;
use Slim\Http\ServerRequest;

class GameIntegrationController extends Controller
{
    protected const SERVER_ATTRIBUTE = 'server';
    protected const SERVER_STORAGE_PATH_FORMAT = 'game-integration/servers/%d/%s';
    protected const USER_EXTERNAL_ACCOUNT_ID_ARGUMENT = 'external_account_id';

    /**
     * Returns information about the authenticated server.
     *
     * Additionally returns actions and stores metadata if requested.
     */
    public function meta(ServerRequest $request, Response $response, array $args): ResponseInterface
    {
        $server = $request->getAttribute(static::SERVER_ATTRIBUTE);
        $server->metadata ??= [];
        $actions = [];

        if ($request->isPost()) {
            if (is_array($metadata = $request->getParam('metadata')))
                $server->mergeMetadata($metadata)->save();
        }

        if (is_array($requestedActions = $request->getParam('actions')))
            if (in_array('settings', $requestedActions))
                $actions[] = GameIntegration::getSettingsAction($server);

        return $response->withJson([
            'server' => $server->makeVisible('metadata'),
            'actions' => $actions,
        ]);
    }

    /**
     * Returns a batch of actions to be executed.
     *
     * Should be polled periodically by the game server.
     * Updates connecting users if present in the request.
     */
    public function poll(ServerRequest $request, Response $response, array $args): ResponseInterface
    {
        $server = $request->getAttribute(static::SERVER_ATTRIBUTE);
        $players = $request->getParam('players', []);

        if (!empty($players)) {
            $accountSourceId = array_key_first($players);
            $players = $players[$accountSourceId];
        }

        $accountIdMapper = static fn (?array $accounts): array => static::delimitedStringToArray((string) ($accounts['ids'] ?? ''));
        $playerAccountIds = (object) array_map($accountIdMapper, $players);

        $actions = GameIntegration::getServerActions($server)
            ->merge(GameIntegration::getUserActions($server, $playerAccountIds->connecting ?? [], true))
            ->merge(GameIntegration::getUserActions($server, $playerAccountIds->connected ?? [], false));

        /** @deprecated 2.14.0 */
        $actions = $actions->map(static fn ($action) => array_filter(
            $action,
            static fn ($key) => $key !== 'legacy_api_mapping',
            \ARRAY_FILTER_USE_KEY
        ));

        if (property_exists($playerAccountIds, 'connecting')) {
            $playerNames = static::delimitedStringToArray(
                urldecode((string) ($players['connecting']['names'] ?? ''))
            );

            GameIntegration::updateUserDetails($server, $playerAccountIds->connecting, $playerNames);
        }

        $server->touchPoll();

        return $response
            ->withHeader('X-RateLimit-Limit', 1)
            ->withHeader('X-RateLimit-Remaining', 1)
            ->withHeader(
                'X-RateLimit-Reset',
                isset($server->poll_interval) && $server->poll_interval > 0 ?
                    $server->poll_interval :
                    GameIntegration::POLL_INTERVAL_FALLBACK
            )
            ->withJson($actions);
    }

    protected static function delimitedStringToArray(string $string, string $delimiter = ','): array
    {
        return array_filter(
            explode($delimiter, $string),
            static fn ($item) => !empty($item)
        );
    }

    /**
     * Finalizes the specified execution of an action.
     *
     * Should be called by the game server after
     * processing an action with an identifier.
     */
    public function finishActionExecution(ServerRequest $request, Response $response, array $args): ResponseInterface
    {
        $error = $request->getParam('error');
        $success = empty($error);

        GameIntegration::setActionExecutionStatus(
            $args['execution_id'],
            $success,
            $success ? null : "[API] {$error}"
        );

        return $response->withStatus(204);
    }

    public function storeUserBan(ServerRequest $request, Response $response, array $args): ResponseInterface
    {
        $params = $request->getParams();
        $server = $request->getAttribute(static::SERVER_ATTRIBUTE);
        $externalAccountSourceId = GameIntegration::getExternalAccountSourceId($server);

        GameIntegration::banUser(
            $server,
            $args[static::USER_EXTERNAL_ACCOUNT_ID_ARGUMENT],
            ($params['scope'] ?? null) === 'global',
            $params['duration_minutes'] ?? -1,
            $params['reason'] ?? null,
            $params["admin_{$externalAccountSourceId}_account_id"] ?? null
        );

        return $response->withStatus(204);
    }

    public function destroyUserBans(ServerRequestInterface $request, Response $response, array $args): ResponseInterface
    {
        $server = $request->getAttribute(static::SERVER_ATTRIBUTE);

        GameIntegration::unbanUser($server, $args[static::USER_EXTERNAL_ACCOUNT_ID_ARGUMENT]);

        return $response->withStatus(204);
    }

    function storeUserRole(ServerRequest $request, Response $response, array $args): ResponseInterface
    {
        $server = $request->getAttribute(static::SERVER_ATTRIBUTE);
        $externalAccountId = $args[static::USER_EXTERNAL_ACCOUNT_ID_ARGUMENT];
        $roleIngameEquivalent = $request->getParam('name');

        if (empty($roleIngameEquivalent))
            throw new HttpBadRequestException($request);

        GameIntegration::grantUserRole(
            $server,
            $externalAccountId,
            $roleIngameEquivalent
        );

        return $response->withStatus(204);
    }

    function destroyUserRole(ServerRequestInterface $request, Response $response, array $args): ResponseInterface
    {
        GameIntegration::revokeUserRole(
            $request->getAttribute(static::SERVER_ATTRIBUTE),
            $args[static::USER_EXTERNAL_ACCOUNT_ID_ARGUMENT],
            $args['role_ingame_equivalent']
        );

        return $response->withStatus(204);
    }

    public function indexUserPrimaryRole(ServerRequestInterface $request, Response $response, array $args): ResponseInterface
    {
        $role = GameIntegration::getUserPrimaryRole(
            $request->getAttribute(static::SERVER_ATTRIBUTE),
            $args[static::USER_EXTERNAL_ACCOUNT_ID_ARGUMENT]
        );

        return $response->withJson(['name' => $role]);
    }

    public function storeUserPrimaryRole(ServerRequest $request, Response $response, array $args): ResponseInterface
    {
        GameIntegration::setUserPrimaryRole(
            $request->getAttribute(static::SERVER_ATTRIBUTE),
            $args[static::USER_EXTERNAL_ACCOUNT_ID_ARGUMENT],
            $request->getParam('name')
        );

        return $response->withStatus(204);
    }

    public function linkUser(ServerRequest $request, Response $response, array $args): ResponseInterface
    {
        $server = $request->getAttribute(static::SERVER_ATTRIBUTE);
        $token = $request->getParam('token');

        if (
            empty($token) ||
            !GameIntegration::mergeUser(
                $server,
                $args[static::USER_EXTERNAL_ACCOUNT_ID_ARGUMENT],
                $token
            )
        )
            throw new HttpBadRequestException($request);

        return $response->withStatus(204);
    }

    public function showBlob(ServerRequest $request, Response $response, array $args): ResponseInterface
    {
        return $this->delegateToBlobController('show', $request, $response, $args);
    }

    public function updateBlob(ServerRequest $request, Response $response, array $args): ResponseInterface
    {
        return $this->delegateToBlobController('update', $request, $response, $args);
    }

    protected function delegateToBlobController(string $method, ServerRequest $request, Response $response, array $args): ResponseInterface
    {
        $blobController = $this->container->get(BlobController::class);

        if (!$blobController instanceof BlobController)
            throw new HttpInternalServerErrorException($request);

        $server = $request->getAttribute(static::SERVER_ATTRIBUTE);
        $pathSuffix = $args['path'] ?? null;

        if (empty($pathSuffix))
            throw new HttpBadRequestException($request);

        $args['path'] = sprintf(static::SERVER_STORAGE_PATH_FORMAT, $server->id, $pathSuffix);
        $visibility = $request->getParam('visibility');

        return $blobController->$method($request, $response, $args, $visibility);
    }
}
