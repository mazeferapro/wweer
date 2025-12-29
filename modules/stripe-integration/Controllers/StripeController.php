<?php

namespace Modules\StripeIntegration\Controllers;

use App\Controllers\Controller;
use App\Models\Setting;
use App\Models\StorePayment;
use App\Services\Store;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\UriInterface;
use Slim\Http\Response;
use Slim\Routing\RouteContext;
use Stripe\Checkout\Session as StripeSession;
use Stripe\Event;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Stripe;
use Stripe\StripeClient;
use Stripe\Webhook;
use UnexpectedValueException;

class StripeController extends Controller
{
    protected function fullUrl(UriInterface $baseUri, string $urlOrPath)
    {
        return filter_var($urlOrPath, \FILTER_VALIDATE_URL) ?
            $urlOrPath :
            $baseUri->withPath($urlOrPath);
    }

    public function session(ServerRequestInterface $request, Response $response): ResponseInterface
    {
        $settings = Setting::getByCategory('store');
        $params = $request->getParsedBody();
        $total = $request->getAttribute('total');

        $metadata = [
            'user_id' => $this->auth->id(),
            'type' => $params['type'],
            'total' => $total
        ];

        if ($params['type'] == 'credits') {
            $metadata['quantity'] = $params['quantity'];
            $lineItem = [
                'price_data' => [
                    'product_data' => [
                        'name' => 'Credits',
                    ],
                    'unit_amount' => $total / $params['quantity'],
                    'currency' => $settings['currency'],
                ],
                'quantity' => $params['quantity']
            ];
        } else if ($params['type'] == 'package') {
            $package = $request->getAttribute('package');
            $description = $package->description ?? $package->short_description;

            $metadata['package_id'] = $package->id;
            $lineItem = [
                'price_data' => [
                    'product_data' => [
                        'name' => $package->name,
                        'images' => $package->image ? [$this->fullUrl($request->getUri(), $package->image)] : null,
                    ],
                    'unit_amount' => $total,
                    'currency' => $settings['currency'],
                ],
                'quantity' => 1
            ];

            if (!empty($description)) $lineItem['price_data']['product_data']['description'] = strip_tags($description);
        }

        $stripe = new StripeClient($settings['stripe_secret_key']);

        $customers = $stripe->customers->search([
            'query' => "metadata['user_id']:'{$this->auth->id()}'",
            'limit' => 1,
        ]);

        $customer = !empty($customers->data) ? $customers->data[0] : $stripe->customers->create(['metadata' => ['user_id' => $this->auth->id()]]);

        Stripe::setApiKey($settings['stripe_secret_key']);
        Stripe::setApiVersion('2022-08-01');

        $returnUrl = RouteContext::fromRequest($request)->getRouteParser()->fullUrlFor($request->getUri(), 'store_purchases');

        $session = StripeSession::create([
            'customer' => $customer->id,
            'payment_method_types' => ['card'],
            'line_items' => [$lineItem ?? null],
            'metadata' => $metadata,
            'mode' => 'payment',
            'success_url' => $returnUrl,
            'cancel_url' => $returnUrl,
        ]);

        return $response->withJSON(['session_id' => $session]);
    }

    public function webhook(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $storeSettings = Setting::where('category', 'store')->get()->keyBy('setting')->toArray();

        $payload = @file_get_contents('php://input');

        try {
            $event = Webhook::constructEvent(
                $payload,
                $request->getHeader('Stripe-Signature')[0],
                $storeSettings['stripe_webhook_signing_secret']['value']
            );
        } catch (UnexpectedValueException $exception) {
            return $response->withStatus(400);
        } catch (SignatureVerificationException $exception) {
            return Store::logFailedPayment('Invalid signature', 'stripe', null, $response);
        }

        if (isset($event))
            switch ($event->type) {
                case 'checkout.session.completed':
                    if (($failureResponse = static::handleCheckoutSessionCompleted($event, $response)) !== null)
                        return $failureResponse;
                    break;
                case 'charge.dispute.funds_withdrawn':
                    static::handleChargeDisputeFundsWithdrawn($event);
                    break;
            }

        return $response->withStatus(204);
    }

    protected static function handleCheckoutSessionCompleted(Event $event, ResponseInterface $response): ?ResponseInterface
    {
        $checkoutSession = $event->data->object;

        if (StorePayment::where('processor_id', $checkoutSession->payment_intent)->exists())
            return Store::logFailedPayment('Duplicate payment_intent', 'stripe', $checkoutSession->payment_intent, $response);

        Store::handlePayment([
            'processor' => 'stripe',
            'processor_id' => $checkoutSession->payment_intent,
            'total' => (int) $checkoutSession->metadata->total,
            'currency' => strtoupper($checkoutSession->currency),
            'type' => $checkoutSession->metadata->type,
            'quantity' => $checkoutSession->metadata->quantity ?? 1,
            'package_id' => $checkoutSession->metadata->package_id ?? null,
            'user_id' => $checkoutSession->metadata->user_id
        ], $response);

        return null;
    }
    protected static function handleChargeDisputeFundsWithdrawn(Event $event): void
    {
        $payment = StorePayment::where([
            'processor' => 'stripe',
            'processor_id' => $event->data->object->payment_intent
        ])->first();

        if ($payment) Store::handleChargeback($payment);
    }
}
