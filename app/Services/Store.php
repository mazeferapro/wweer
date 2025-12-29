<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Server;
use App\Models\Setting;
use App\Models\StoreCredit;
use App\Models\StoreFailedPaymentLog;
use App\Models\StorePackage;
use App\Models\StorePackageAction;
use App\Models\StorePackageActionExecution;
use App\Models\StorePackagePurchase;
use App\Models\StorePayment;
use App\Models\User;
use App\Models\UserExternalAccount;
use Carbon\Carbon;
use Illuminate\Container\Container;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Database\Capsule\Manager as DB;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Collection;
use Psr\Http\Message\ResponseInterface;
use Throwable;

class Store
{
    protected static $paymentProcessors = [];

    public static function enabled()
    {
        return Setting::getByCategory('general')
            ->get('store_enabled', false);
    }

    public static function registerPaymentProcessor(array $processor): void
    {
        static::$paymentProcessors[$processor['identifier']] = $processor;
    }

    public static function getPaymentProcessors(bool $includeScript = false, bool $includeSettings = false): array
    {
        return array_map(static function ($processor) use ($includeScript, $includeSettings) {
            $data = [
                'enabled' => Setting::getByCategory('store')->get("{$processor['identifier']}_enabled", false),
                'identifier' => $processor['identifier'],
                'name' => $processor['name'],
                'icon' => $processor['icon'],
            ];

            if ($includeScript)
                $data['process_script'] = is_callable($processor['process_script']) ? $processor['process_script']() : $processor['process_script'];

            if ($includeSettings) {
                $data['payment_dashboard_url'] = $processor['payment_dashboard_url'];
                $data['settings'] =  $processor['settings'];
            }

            return $data;
        }, static::$paymentProcessors);
    }

    /**
     * Adjusts the user's credits balance.
     *
     * @return null|StoreCredit The balance entry, if an adjustment was made.
     */
    public static function adjustCreditsBalance(User $user, int $amount, ?array $metadata = null, ?User $actor = null): ?StoreCredit
    {
        $userAttribute = ['user_id' => $user->id];

        DB::beginTransaction();

        $creditsRecord = StoreCredit::where($userAttribute)
            ->lockForUpdate()->first();

        $currentBalance = $creditsRecord ? $creditsRecord->balance : 0;
        $adjustedBalance = $currentBalance + $amount;

        if ($adjustedBalance < 0) {
            DB::rollback();
            return null;
        }

        /** @var StoreCredit */
        $creditsRecord = StoreCredit::create(array_merge($userAttribute, [
            'balance' => $adjustedBalance,
            'actor_user_id' => $actor->id,
        ]));

        if (isset($metadata))
            $creditsRecord->mergeMetadata($metadata);

        $creditsRecord->setMetadatum('amount', $amount);

        $creditsRecord->save();

        DB::commit();

        return $creditsRecord;
    }

    public static function purchaseLimitReached(User $user, StorePackage $package): bool
    {
        return ($package->purchase_limit && $package->purchases()->where('user_id', $user->id)->count() >= $package->purchase_limit);
    }

    public static function grantPackage(StorePackage $package, User $user, ?array $metadata = null, ?StorePayment $payment = null, ?StoreCredit $creditsRecord = null): void
    {
        DB::transaction(function () use ($package, $user, $metadata, $payment, $creditsRecord) {
            if (!$package->isPermanent()) {
                $expiry = Carbon::now()->addDays($package->valid_for);
                $activePurchase = $package->purchases()->where('user_id', $user->id)->timed()->valid()->first();

                if ($activePurchase !== null) {
                    $expiry = $activePurchase->expires_at->addDays($package->valid_for);
                    $activePurchase->update(['expires_at' => Carbon::now()]);
                }
            }

            $packageInstance = StorePackagePurchase::create([
                'user_id' => $user->id,
                'package_id' => $package->id,
                'payment_id' => $payment->id ?? null,
                'store_credit_id' => $creditsRecord->id ?? null,
                'expires_at' => $expiry ?? null
            ]);

            if (isset($metadata))
                $packageInstance->mergeMetadata($metadata);

            $packageInstance->setMetadatum('package_name', $package->name);

            $packageInstance->save();
        });

        foreach ($package->grantedRoles as $role)
            $user->addRole($role->rid);
    }

    public static function logFailedPayment(string $message, string $processor, $processor_id, ResponseInterface $response): ResponseInterface
    {
        StoreFailedPaymentLog::create([
            'processor' => $processor,
            'processor_id' => $processor_id,
            'message' => $message
        ]);
        return $response->withStatus(200);
    }

    public static function handlePayment(array $data, $response)
    {
        if (StorePayment::where(['processor_id' => $data['processor_id'], 'processor' => $data['processor']])->exists())
            return;

        $paymentHandler = static function () use ($data) {
            $payment = StorePayment::create([
                'processor_id' => $data['processor_id'],
                'processor' => $data['processor'],
                'user_id' => $data['user_id'],
                'currency' => $data['currency'],
                'total' => $data['total']
            ]);

            if ($data['type'] === 'credits') {
                $user = User::findOrFail($data['user_id']);

                self::adjustCreditsBalance(
                    $user,
                    $data['quantity'],
                    ['event' => 'payment'],
                    $user
                );
            } else if ($data['type'] === 'package') {
                $package = StorePackage::findOrFail($data['package_id']);
                $user = User::findOrFail($data['user_id']);
                self::grantPackage($package, $user, null, $payment);
            }
        };

        try {
            DB::connection()->transaction($paymentHandler);
        } catch (Throwable $exception) {
            static::logFailedPayment($exception->getMessage(), $data['processor'], $data['processor_id'], $response);

            throw $exception;
        }
    }

    /**
     * Bans a user after a lost dispute.
     */
    public static function handleChargeback(StorePayment $payment): void
    {
        /** @var Translator */
        $translator = Container::getInstance()->get(Translator::class);

        $payment->user->ban('global', 0, $translator->get('store_payment_chargeback_ban_reason'));

        Notification::sendToPermissionBearers(
            'store_manage_user',
            'store_payment_chargeback',
            [
                'payment_id' => $payment->id
            ]
        );
    }

    /**
     * Returns the store package actions for the given server.
     */
    public static function getPackageActions(Server $server): array
    {
        $game = $server->getGame();

        if (!isset($game))
            return [];

        $externalAccountSourceId = $game::getAccountSourceId();

        return array_merge(
            StorePackageAction::getUniversal(
                $externalAccountSourceId,
                !empty($game->getRconClass()) && $server->rconConfigured()
            ),
            $game::getStorePackageActions() ?? []
        );
    }

    /**
     * Returns actions from store packages.
     *
     * @param bool $usersConnecting Whether the given batch of accounts is being polled for the first time during their game session.
     * @param bool $userPresenceRequired If false, may return user-presenceless actions for accounts beyond those passed to the method.
     */
    public static function getUserPackageActions(Server $server, array $externalAccountIds, bool $usersConnecting = false, bool $userPresenceRequired = true): Collection
    {
        $game = $server->getGame();

        if (!isset($game))
            return new Collection();

        $externalAccountSourceId = $game::getAccountSourceId();

        DB::beginTransaction();

        $availableForExecution = static fn (Builder $query) => $query
            ->whereNull('executions.id')
            ->orWhere('executions.status', '=', StorePackageActionExecution::STATUS_QUEUED)
            // Exclude active phase actions, as they should never be queued.
            ->where('actions.phase', '!=', StorePackageAction::PHASE_ACTIVE);

        $purchaseRedeemableAndActive = static fn (Builder $query) => $query
            ->where(
                static fn (Builder $query) => $query
                    ->where('purchases.expires_at', '>', Carbon::now())
                    ->orWhereNull('purchases.expires_at')
            )->where(static function (Builder $query) use ($server, $usersConnecting) {
                $query->where('actions.phase', '=', StorePackageAction::PHASE_REDEEMABLE);

                $query->orWhere('actions.phase', '=', StorePackageAction::PHASE_ACTIVE)
                    // Enforce user presence requirement invariant.
                    ->where('actions.user_presence_required', '=', 1)
                    // Execute active phase actions only once per game session...
                    ->when(
                        // by (implicitly) requiring that the user is connecting...
                        !$usersConnecting,
                        static fn ($query) => $query
                            // or that the purchase was made after the previous poll
                            // (meaning the action cannot have been executed when they were connecting).
                            ->where('purchases.purchased_at', '>', $server->getLastPolledAt())
                    );

                // Get actions for the active/redeemable phases regardless of creation time.
            });

        $purchaseExpiring = static fn (Builder $query) => $query
            ->where('purchases.expires_at', '<=', Carbon::now())
            ->where('actions.phase', '=', StorePackageAction::PHASE_EXPIRING)
            // Filter to expiry actions created before the purchase expired.
            ->where('actions.created_at', '<=', $query->raw('purchases.expires_at'));

        $purchaseActions =
            DB::table((new StorePackagePurchase())->getTable() . ' AS purchases')
            ->lockForUpdate()
            ->join((new User())->getTable() . ' AS users', 'purchases.user_id', '=', 'users.id')
            ->leftJoin(
                (new UserExternalAccount())->getTable(),
                static function (JoinClause $join) use ($externalAccountSourceId) {
                    // Require an account from the game's source to be linked.
                    $join->on('purchases.user_id', '=', 'user_external_accounts.user_id')
                        ->where('user_external_accounts.source_id', '=', $externalAccountSourceId);
                }
            )
            ->join((new StorePackage())->getTable() . ' AS packages', 'packages.id', '=', 'purchases.package_id')
            ->join((new StorePackageAction())->getTable() . ' AS actions', 'packages.id', '=', 'actions.store_package_id')
            ->leftJoin(
                (new StorePackageActionExecution())->getTable() . ' AS executions',
                static fn (JoinClause $join) => $join
                    ->on('actions.id', '=', 'executions.store_package_action_id')
                    ->on('purchases.id', '=', 'executions.store_package_purchase_id')
            )
            ->whereNotNull('actions.payload')
            ->where(static function (Builder $query) use ($externalAccountIds, $userPresenceRequired) {
                $query->whereIn('user_external_accounts.external_account_id', $externalAccountIds);

                if (!$userPresenceRequired)
                    $query->orWhereNull('actions.user_presence_required');
            })
            ->where('packages.server_id', '=', $server->id)
            ->where($availableForExecution)
            ->where(static fn (Builder $query) => $query
                // ALways run explicitly queued action executions.
                ->where('executions.status', '=', StorePackageActionExecution::STATUS_QUEUED)
                // Execute remaining actions when applicable.
                ->orWhere($purchaseRedeemableAndActive)
                ->orWhere($purchaseExpiring))
            ->select([
                'actions.*',
                'actions.id as action_id',
                'purchases.*',
                'purchases.id as purchase_id',
                'users.*',
            ])
            ->get();

        $serverActions = Store::getPackageActions($server);

        $mapped = $purchaseActions->map(
            static fn (object $row) =>
            static::mapPackagePurchaseAction(
                StorePackageAction::fromQueryBuilderResult($row, ['id' => $row->action_id]),
                StorePackagePurchase::fromQueryBuilderResult($row, ['id' => $row->purchase_id])
                    ->setRelation('user', User::fromQueryBuilderResult($row, ['id' => $row->user_id])),
                $serverActions[$row->type] ?? null,
                $externalAccountSourceId
            )
        );

        DB::commit();

        return $mapped;
    }

    /**
     * Process an action into an integration-executable format.
     *
     * Creates or updates the corresponding action execution.
     */
    protected static function mapPackagePurchaseAction(StorePackageAction $action, StorePackagePurchase $purchase, ?array $serverAction, string $externalAccountSourceId): array
    {
        $mapped = [
            'type' => $serverAction['type'] ?? $action->type,
            'payload' => is_callable($serverAction['resolver'] ?? null) ?
                $serverAction['resolver']($action->payload, $purchase->user, $purchase) :
                $action->payload,
            /** @deprecated 2.14.0 */
            'legacy_api_mapping' => [
                "player_{$externalAccountSourceId}_account_id" => $purchase->user->getExternalAccountId($externalAccountSourceId),
                'action_phase' => $action->phase,
                'package_name' => $action->storePackage->name ?? $action->type,
            ],
        ];

        if ($action->phase !== StorePackageAction::PHASE_ACTIVE) {
            $execution = StorePackageActionExecution::updateOrCreate([
                'store_package_action_id' => $action->id,
                'store_package_purchase_id' => $purchase->id,
                'status' => StorePackageActionExecution::STATUS_QUEUED,
            ], [
                'status' => StorePackageActionExecution::STATUS_PENDING,
            ]);

            $mapped['execution_id'] = $execution->id;
        }

        return $mapped;
    }
}
