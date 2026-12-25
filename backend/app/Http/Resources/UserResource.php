<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Unified user payload used by login, registration, /auth/me and the admin
 * user-management endpoints. Keeps the frontend contract in one place.
 *
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'university_id' => $this->university_id,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'role' => $this->role->value,
            'department_id' => $this->department_id,
            'department_name' => $this->relationLoaded('department') ? $this->department?->name : null,
            'is_active' => $this->is_active,
        ];
    }
}
