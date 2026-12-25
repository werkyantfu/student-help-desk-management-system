<?php

declare(strict_types=1);

namespace App\Http\Requests\SupportRequests;

use App\Enums\SupportRequestStatus;
use App\Models\SupportRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Validator;

class UpdateStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        // Students cannot change status directly (they use the reopen endpoint).
        return $user !== null && $user->role->isStaff();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', new Enum(SupportRequestStatus::class)],
        ];
    }

    /**
     * After confirming the value is a valid enum member, verify the transition
     * is permitted from the ticket's current status. This surfaces as a clean
     * 422 validation error rather than an exception from WorkflowService.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            if ($v->errors()->has('status')) {
                return; // already failed enum check
            }

            /** @var SupportRequest|null $ticket */
            $ticket = $this->route('ticket');

            if ($ticket === null) {
                return;
            }

            $to = SupportRequestStatus::tryFrom((string) $this->input('status'));

            if ($to === null) {
                return; // caught by enum rule above
            }

            $from = $ticket->status;

            if (! $from->canTransitionTo($to)) {
                $allowed = array_map(
                    static fn (SupportRequestStatus $s) => $s->value,
                    $from->allowedTransitions()
                );

                $v->errors()->add(
                    'status',
                    sprintf(
                        'Cannot transition from "%s" to "%s". Allowed: [%s].',
                        $from->value,
                        $to->value,
                        implode(', ', $allowed) ?: 'none'
                    )
                );
            }
        });
    }
}
