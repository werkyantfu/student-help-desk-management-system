<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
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
            'university_id'  => ['required', 'string', 'max:50', 'unique:users,university_id'],
            'full_name'      => ['required', 'string', 'max:150'],
            'email'          => ['required', 'email:rfc', 'max:255', 'unique:users,email'],
            'password'       => ['required', Password::min(8)->mixedCase()->numbers()],
            'role'           => ['required', new Enum(Role::class)],
            'department_id'  => ['nullable', 'integer', 'exists:departments,id'],
            'is_active'      => ['sometimes', 'boolean'],
        ];
    }
}
