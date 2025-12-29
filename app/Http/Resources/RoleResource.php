<?php

namespace App\Http\Resources;

class RoleResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'name' => $this->name,
            'icon' => $this->icon,
            'color' => $this->color,
        ];
    }
}
