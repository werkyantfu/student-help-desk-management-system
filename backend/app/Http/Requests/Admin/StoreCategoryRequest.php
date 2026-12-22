<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\Priority;
use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class StoreCategoryRequest extends FormRequest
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
            'department_id'    => ['required', 'integer', 'exists:departments,id'],
            'name'             => ['required', 'string', 'max:150'],
            'default_priority' => ['required', new Enum(Priority::class)],
            'sla_hours'        => ['required', 'integer', 'min:1', 'max:720'],
            'is_active'        => ['sometimes', 'boolean'],
        ];
    }
}
