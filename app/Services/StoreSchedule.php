<?php

namespace App\Services;

use App\Models\Server;
use App\Models\StorePackageAction;
use App\Models\StorePackageActionExecution;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Capsule\Manager as DB;
use Illuminate\Database\Eloquent\Builder;
use Throwable;

/**
 * Methods related to the store functionality to be called by a schedule worker.
 */
class StoreSchedule
{
    protected const PACKAGE_ACTION_EXECUTION_TIMEOUT_MINUTES = 10;

    protected const PACKAGE_ACTION_EXECUTION_AUTO_REQUEUE_MAX_ATTEMPTS = 10;
    protected const PACKAGE_ACTION_EXECUTION_AUTO_REQUEUE_INTERVAL_MINUTES = 15;

    /**
     * Updates the status of package action executions which have been pending for too long.
     */
    public static function timeoutPackageActionExecutions()
    {
        StorePackageActionExecution::query()
            ->where('status', StorePackageActionExecution::STATUS_PENDING)
            ->where('updated_at', '<=', Carbon::now()->subMinutes(static::PACKAGE_ACTION_EXECUTION_TIMEOUT_MINUTES))
            ->update([
                'status' => StorePackageActionExecution::STATUS_FAILED,
                'error' => 'Timed out.',
            ]);
    }

    /**
     * Queues new instances of failed package action executions.
     */
    public static function requeueFailedPackageActionExecutions(): void
    {
        $attributes = ['store_package_action_id', 'store_package_purchase_id'];

        $failedExecutions = StorePackageActionExecution::query()
            ->select($attributes)
            ->whereDoesntHave(
                'storePackageAction',
                // Exclude executions for active phase actions, as they should never be queued.
                static fn (Builder $query) => $query->where('phase', StorePackageAction::PHASE_ACTIVE)
            )
            ->groupBy($attributes)
            ->havingRaw("SUM(`status` != ?) = 0", [
                StorePackageActionExecution::STATUS_FAILED,
            ])
            ->havingRaw('COUNT(`id`) < ?', [
                static::PACKAGE_ACTION_EXECUTION_AUTO_REQUEUE_MAX_ATTEMPTS,
            ])
            ->havingRaw('MAX(`updated_at`) <= ?', [
                Carbon::now()
                    ->subMinutes(static::PACKAGE_ACTION_EXECUTION_AUTO_REQUEUE_INTERVAL_MINUTES),
            ])
            ->get();

        StorePackageActionExecution::insert(
            $failedExecutions->map(static fn ($execution) => array_merge(
                $execution->only($attributes),
                ['status' => StorePackageActionExecution::STATUS_QUEUED]
            ))->toArray()
        );
    }

    /**
     * Executes user-presenceless package actions using RCON.
     */
    public static function executeRconPackageActions()
    {
        $servers = Server::integrationInactive()
            ->whereHas('packages.actions')
            ->get()
            ->filter(
                static fn (Server $server) =>
                $server->rconConfigured() &&
                    $server->getGame() !== null
            );

        foreach ($servers as $server) {
            /** @var Server $server */

            $game = $server->getGame();

            if (!isset($game))
                continue;

            $actions = static::getUserPresencelessPackageActions($server);

            if (empty($actions))
                continue;

            $externalAccountSourceId = $game::getAccountSourceId();

            foreach ($actions as $action) {
                $error = static::executeRconPackageAction($server, $externalAccountSourceId, $action);
                $success = empty($error);

                GameIntegration::setActionExecutionStatus(
                    $action['execution_id'],
                    $success,
                    $success ? null : "[Schedule] {$error}"
                );
            }
        }
    }

    /**
     * Returns due actions which don't require user presence for the given server.
     */
    protected static function getUserPresencelessPackageActions(Server $server): array
    {
        DB::beginTransaction();

        $dueActions = Store::getUserPackageActions($server, [], false, false);
        $executableActions = [];

        foreach ($dueActions as $action) {
            if (!in_array($action['type'], ['command', 'roles'])) {
                // Queue due actions which can't be executed in RCON.
                StorePackageActionExecution::find($action['execution_id'])
                    ->update(['status' => StorePackageActionExecution::STATUS_QUEUED]);

                continue;
            }

            $executableActions[] = $action;
        }

        DB::commit();

        return $executableActions;
    }

    /**
     * Attempts to execute the given package action using RCON.
     *
     * @return null|string An error message, if any.
     */
    protected static function executeRconPackageAction(Server $server, string $externalAccountSourceId, array $action): ?string
    {
        ['type' => $type, 'payload' => $payload] = $action;

        try {
            if ($type === 'roles') {
                $commandKey = !empty($payload['grant']) ? 'role_grant' : 'role_revoke';
                $user = User::externalAccountLinked($externalAccountSourceId, $payload["player_{$externalAccountSourceId}_account_id"])->first();
                $roleIngameEquivalent = $payload[$commandKey === 'role_grant' ? 'grant' : 'revoke'][0];

                $command = $server->getConsoleCommand($commandKey, $user, $roleIngameEquivalent);
            } else {
                $command = $payload;
            }

            if (empty($command))
                return "No command found by key \"{$commandKey}\" for game \"{$server->getGame()->getName()}\".";

            ['success' => $success, 'data' => $error] =
                $server->rconCommand($command);

            if (!$success)
                return mb_convert_encoding($error, 'utf8');
        } catch (Throwable $exception) {
            return $exception->getMessage();
        }

        return null;
    }
}
