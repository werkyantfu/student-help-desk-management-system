<?php

declare(strict_types=1);

namespace App\Http\Requests\SupportRequests;

use App\Enums\Role;
use App\Enums\SupportRequestStatus;
use App\Models\SupportRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'max:10000'],
            'is_internal' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * After field validation:
     *  1. Prevent posting comments on a Closed ticket (staff may still add notes;
     *     students cannot comment on closed tickets at all).
     *  2. Silently strip is_internal=true for non-staff (keeps controller clean).
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            /** @var SupportRequest|null $ticket */
            $ticket = $this->route('ticket');

            if ($ticket === null) {
                return;
            }

            $user = $this->user();

            // Students cannot comment on closed tickets.
            if (
                $user !== null
                && $user->hasRole(Role::Student)
                && $ticket->status === SupportRequestStatus::Closed
            ) {
                $v->errors()->add(
                    'message',
                    'Comments cannot be added to a closed support request.'
                );
            }
        });
    }

    /**
     * Strip is_internal from the validated data for non-staff users so the
     * controller never needs to guard it manually.
     *
     * @return array<string, mixed>
     */
    public function validated($key = null, $default = null): array
    {
        /** @var array<string, mixed> $data */
        $data = parent::validated($key, $default);

        $user = $this->user();

        if ($user === null || ! $user->role->isStaff()) {
            $data['is_internal'] = false;
        }

        return $data;
    }
}
