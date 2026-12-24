<?php

declare(strict_types=1);

namespace App\Http\Requests\Tickets;

use App\Enums\Role;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreFeedbackRequest extends FormRequest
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
            'rating'  => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * After field-level rules pass, enforce the two business constraints that
     * previously lived in the controller:
     *  1. The ticket must be in Resolved or Closed status.
     *  2. Feedback must not already exist for this ticket.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            /** @var Ticket|null $ticket */
            $ticket = $this->route('ticket');

            if ($ticket === null) {
                return;
            }

            if (! in_array($ticket->status, [TicketStatus::Resolved, TicketStatus::Closed], true)) {
                $v->errors()->add(
                    'rating',
                    'Feedback can only be submitted for resolved or closed tickets.'
                );

                return;
            }

            if ($ticket->feedback()->exists()) {
                $v->errors()->add(
                    'rating',
                    'Feedback has already been submitted for this ticket.'
                );
            }
        });
    }
}
