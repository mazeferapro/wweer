<?php

namespace Modules\PaypalIntegration\Controllers;

use Ahc\Jwt\JWT;
use Ahc\Jwt\JWTException;
use App\Controllers\Controller;
use App\Models\Setting;
use App\Models\StorePayment;
use App\Services\Store;
use Exception;
use overint\PaypalIPN;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

class PaypalController extends Controller
{
    protected JWT $jwt;

    public function __construct(JWT $jwt)
    {
        $this->jwt = $jwt;
    }

    public function ipn(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $settings = Setting::getByCategory('store');
        $params = $request->getParsedBody();

        $ipn = new PaypalIPN();

        if ($settings['paypal_sandbox_mode'])
            $ipn->useSandbox();

        try {
            if (!$ipn->verifyIPN()) {
                if (!$settings['paypal_sandbox_mode'] && isset($params['test_ipn'])) {
                    return Store::logFailedPayment('Received from sandbox while live', 'paypal', $params['txn_id'], $response);
                } else {
                    return Store::logFailedPayment('Unauthorized', 'paypal', $params['txn_id'], $response);
                }
            }
        } catch (Exception $exception) {
            return Store::logFailedPayment($exception->getMessage(), 'paypal', $params['txn_id'], $response);
        }

        $receiverEmail = strtolower($params['receiver_email']);
        if ($receiverEmail !== strtolower($settings['paypal_email'])) {
            return Store::logFailedPayment("Receiver email mismatch ({$receiverEmail})", 'paypal', $params['txn_id'], $response);
        }

        if (StorePayment::where('processor_id', $params['txn_id'])->exists()) {
            return Store::logFailedPayment('Duplicate txn_id', 'paypal', $params['txn_id'], $response);
        }

        if ($params['payment_status'] != 'Completed' && $params['payment_status'] != 'Reversed') {
            return Store::logFailedPayment("Payment not completed (status: {$params['payment_status']})", 'paypal', $params['txn_id'], $response);
        }

        if ($params['mc_currency'] != $settings['currency']) {
            return Store::logFailedPayment("Invalid currency ({$params['mc_currency']})", 'paypal', $params['txn_id'], $response);
        }

        $total = (int) round($params['mc_gross'] * 100);

        if ($params['payment_status'] === 'Completed' && $params['txn_type'] !== 'adjustment') {
            $id = $params['txn_id'];

            try {
                $payload = $this->jwt->decode($params['custom']);
            } catch (JWTException $exception) {
                return Store::logFailedPayment('Failed to decode JWT. Message: ' . $exception->getMessage(), 'paypal', $id, $response);
            }

            if ($total < (int) $payload['total']) {
                return Store::logFailedPayment("Paid amount ($total) less than required by order contents ({$payload['total']})", 'paypal', $id, $response);
            }

            Store::handlePayment([
                'processor' => 'paypal',
                'processor_id' => $id,
                'total' => $total,
                'currency' => $params['mc_currency'],
                'type' => $payload['type'],
                'quantity' => $payload['quantity'],
                'package_id' => $payload['package_id'] ?? null,
                'user_id' => $payload['user_id']
            ], $response);
        } elseif (
            $params['payment_status'] === 'Reversed' &&
            $params['reason_code'] !== 'refund'
        ) {
            $payment = StorePayment::where([
                'processor' => 'paypal',
                'processor_id' => $params['parent_txn_id']
            ])->first();

            if ($payment) Store::handleChargeback($payment);
        }

        return $response->withStatus(204);
    }
}
