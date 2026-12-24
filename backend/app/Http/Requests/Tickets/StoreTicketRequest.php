<?php

declare(strict_types=1);

namespace App\Http\Requests\Tickets;

use App\Enums\Priority;
use App\Enums\Role;
use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Validator;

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
            'department_id' => ['required', 'integer', 'exists:departments,id,is_active,1'],
            'category_id'   => ['required', 'integer', 'exists:categories,id,is_active,1'],
            'title'         => ['required', 'string', 'max:200'],
            'description'   => ['required', 'string', 'max:5000'],
            'building_room' => ['required', 'string', 'max:120'],
            'priority'      => ['sometimes', new Enum(Priority::class)],
        ];
    }

    /**
     * After the individual field rules pass, verify the category actually belongs
     * to the submitted department. This prevents a client from mixing IDs from
     * different departments.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            $departmentId = $this->integer('department_id');
            $categoryId   = $this->integer('category_id');

            // Only run when both IDs are present and individually valid.
            if ($v->errors()->hasAny(['department_id', 'category_id'])) {
                return;
            }

            $category = Category::find($categoryId);

            if ($category === null || $category->department_id !== $departmentId) {
                $v->errors()->add(
                    'category_id',
                    'The selected category does not belong to the chosen department.'
                );
            }
        });
    }
}
