<?php

namespace App\Controllers;

use App\Controllers\ApiResourceController;
use App\Models\Webhook;
use App\Traits\Webhookable;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Exception\HttpNotFoundException;
use Slim\Http\Response;

class WebhookController extends ApiResourceController
{
    public function __construct()
    {
        $this->model = Webhook::class;
    }

    /**
     * Executes a webhook using a corresponding model instance from the database.
     */
    public function testExecution(ServerRequestInterface $request, Response $response, array $args): ResponseInterface
    {
        /** @var Webhook */
        $webhook = Webhook::findOrFail($args['id']);

        $modelInstance = $webhook->getModelInstance();

        if (!$modelInstance)
            throw (new HttpNotFoundException($request))
                ->setDescription("The associated model class <code>{$webhook->model}</code> was not found.");

        /** @var ?Webhookable */
        $modelRecord = $modelInstance->first();

        if (!$modelRecord)
            throw (new HttpNotFoundException($request))
                ->setDescription('No records were found for the associated model.');

        $webhookResponses = $modelRecord->executeWebhooks([$webhook]);

        if (empty($webhookResponses))
            return $response->withStatus(204);

        $webhookResponseData = current(array_map(
            static fn ($response) => $response['state'] === 'fulfilled' ?
                $response['value']->getReasonPhrase() :
                $response['reason']->getMessage(),
            $webhookResponses
        ));

        return $response->withJSON(['data' => $webhookResponseData]);
    }
}
