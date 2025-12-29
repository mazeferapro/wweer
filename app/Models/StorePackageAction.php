<?php

namespace App\Models;

use App\Services\Store;
use App\Traits\InterpolatesExpressions;

class StorePackageAction extends BaseModel
{
    use InterpolatesExpressions;

    protected $fillable = [
        'id',
        'store_package_id',
        'type',
        'payload',
        'phase',
        'user_presence_required',
    ];

    public const PHASE_REDEEMABLE = 'REDEEMABLE';
    public const PHASE_ACTIVE = 'ACTIVE';
    public const PHASE_EXPIRING = 'EXPIRING';

    /**
     * Returns an array keyed with lifecycle phases containing their respective labels & tooltips.
     */
    public static function getLifecyclePhases(): array
    {
        return [
            static::PHASE_REDEEMABLE => [
                'label' => 'Redeemable',
                'tooltip' => 'Runs at the latest when a player with an active purchase of this package connects for the first time.',
            ],
            static::PHASE_ACTIVE => [
                'label' => 'Active',
                'tooltip' => 'Runs every time a player with an active purchase of this package connects.',
            ],
            static::PHASE_EXPIRING => [
                'label' => 'Expiring',
                'tooltip' => 'Runs at the latest when a player with an expired purchase of this package connects for the first time.',
            ],
        ];
    }

    public function storePackage()
    {
        return $this->belongsTo(StorePackage::class);
    }

    /**
     * Enforces implicit and hardcoded user presence requirements.
     */
    public function setUserPresenceRequiredAttribute($value): void
    {
        if ($this->phase === static::PHASE_ACTIVE) {
            $value = true;
        } else {
            $server = $this->storePackage->server;
            $actions = Store::getPackageActions($server);

            if (
                array_key_exists($this->type, $actions) &&
                array_key_exists('user_presence_required', $action = $actions[$this->type])
            )
                $value = (bool) $action['user_presence_required'] ? true : null;
        }

        $this->attributes['user_presence_required'] = $value;
    }

    /**
     * Returns the game-agnostic store package actions.
     */
    public static function getUniversal(string $externalAccountSourceId, bool $rcon = false): array
    {
        $actions =  [
            'role_grant' => [
                'type' => 'roles',
                'phases' => [static::PHASE_REDEEMABLE],
                'user_presence_required' => false,
                'resolver' => static fn (?string $payload, User $user) => [
                    "player_{$externalAccountSourceId}_account_id" => $user->getExternalAccountId($externalAccountSourceId),
                    'grant' => [
                        Role::where('rid', $payload)->first()->ingame_equivalent ?? null,
                    ],
                    'exhaustive' => false,
                ],
                'input' => [
                    'icon' => 'fa-solid fa-users',
                    'label' => 'Grant role',
                    'type' => 'role',
                ],
            ],
            'role_revoke' => [
                'type' => 'roles',
                'phases' => [static::PHASE_EXPIRING],
                'user_presence_required' => false,
                'resolver' => static function (?string $payload, User $user) use ($externalAccountSourceId) {
                    $role = Role::where('rid', $payload)->first();

                    if ($role) $user->removeRole($role->rid);

                    return [
                        "player_{$externalAccountSourceId}_account_id" => $user->getExternalAccountId($externalAccountSourceId),
                        'revoke' => [
                            $role->ingame_equivalent ?? null,
                        ],
                        'exhaustive' => false,
                    ];
                },
                'input' => [
                    'icon' => 'fa-solid fa-users',
                    'label' => 'Revoke role',
                    'type' => 'role',
                ],
            ]
        ];

        if ($rcon)
            $actions['command'] = [
                'type' => 'command',
                'phases' => [
                    static::PHASE_REDEEMABLE,
                    static::PHASE_EXPIRING,
                ],
                'user_presence_required' => false,
                'resolver' => static fn (?string $payload, User $user, StorePackagePurchase $purchase) =>
                static::interpolateAttributeExpressions($payload, $purchase),
                'input' => [
                    'icon' => 'fa-solid fa-terminal',
                    'label' => 'Remote console command',
                    'type' => 'text',
                    'placeholder' => 'say {user.name} redeemed package {package.name}',
                    'tooltip' => 'Requires the task scheduler for execution.'
                ],
            ];

        return $actions;
    }
}
