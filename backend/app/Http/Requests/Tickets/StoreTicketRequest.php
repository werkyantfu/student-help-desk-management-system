<?php

declare(strict_types=1);

namespace App\Http\Requests\Tickets;

use App\Enums\Priority;
use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(Role::Student) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'category_id'   => ['required', 'integer', 'exists:categories,id'],
            'title'         => ['required', 'string', 'max:200'],
            'description'   => ['required', 'string'],
            'building_room' => ['required', 'string', 'max:120'],
            'priority'      => ['sometimes', new Enum(Priority::class)],
        ];
    }
}
