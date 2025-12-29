<?php

namespace App\Http\Resources;

class UserResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'avatar_url' => $this->avatar,
            'status' => $this->status,
            'joined_at' => $this->created,
            'last_online' => $this->last_online,
            'last_played' => $this->last_played,
            'primary_role' => new RoleResource($this->whenLoaded('role')),
            'roles' => RoleResource::collection($this->whenLoaded('roles')),
            'external_accounts' => $this->whenLoaded(
                'externalAccounts',
                fn () => (object) $this->externalAccounts
                    ->pluck('external_account_id', 'source_id')
                    ->toArray(),
            ),
        ];
    }
}
