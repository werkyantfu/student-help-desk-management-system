<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;

class StoreDepartmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(Role::Admin) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name'          => ['required', 'string', 'max:150', 'unique:departments,name'],
            'code'          => ['required', 'string', 'max:20', 'unique:departments,code'],
            'supervisor_id' => ['nullable', 'integer', 'exists:users,id'],
            'is_active'     => ['sometimes', 'boolean'],
        ];
    }
}
