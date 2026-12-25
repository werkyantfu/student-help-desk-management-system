<?php

declare(strict_types=1);

namespace App\Http\Requests\SupportRequests;

use App\Enums\Role;
use App\Enums\SupportRequestStatus;
use App\Models\SupportRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ReopenSupportRequestRequest extends FormRequest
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
            'reason' => ['required', 'string', 'max:500'],
        ];
    }

    /**
     * Verify the ticket is actually in a reopenable state before the
     * WorkflowService throws an exception about it.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            /** @var SupportRequest|null $ticket */
            $ticket = $this->route('ticket');

            if ($ticket === null) {
                return;
            }

            if (! $ticket->status->canTransitionTo(SupportRequestStatus::Reopened)) {
                $v->errors()->add(
                    'reason',
                    sprintf(
                        'A support request in "%s" status cannot be reopened.',
                        $ticket->status->value
                    )
                );
            }

            // Also confirm this student owns the ticket (belt-and-suspenders
            // alongside SupportRequestPolicy::reopen).
            $user = $this->user();

            if ($user !== null && $ticket->student_id !== $user->id) {
                $v->errors()->add('reason', 'You can only reopen your own support requests.');
            }
        });
    }
}
