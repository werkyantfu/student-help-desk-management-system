<?php

declare(strict_types=1);

namespace App\Http\Requests\SupportRequests;

use App\Enums\Role;
use App\Models\SupportRequest;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class AssignSupportRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->hasRole(Role::FacilityServiceManager, Role::Admin);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // Must be an active technician (role check done in withValidator).
            'technician_id' => ['required', 'integer', 'exists:users,id'],
        ];
    }

    /**
     * After the ID existence check passes, verify:
     *  1. The target user is actually a Technician.
     *  2. The technician belongs to the same department as the ticket.
     *     (Admins bypass the department constraint via the policy but we still
     *      enforce it here so a facility service manager can never assign cross-department.)
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            if ($v->errors()->has('technician_id')) {
                return;
            }

            /** @var User|null $technician */
            $technician = User::find($this->integer('technician_id'));

            if ($technician === null) {
                return;
            }

            if (! $technician->hasRole(Role::Technician)) {
                $v->errors()->add(
                    'technician_id',
                    'The selected user is not a support technician.'
                );

                return;
            }

            if (! $technician->is_active) {
                $v->errors()->add(
                    'technician_id',
                    'The selected support technician account is inactive.'
                );

                return;
            }

            /** @var SupportRequest|null $ticket */
            $ticket = $this->route('ticket');

            if ($ticket === null) {
                return;
            }

            // Facility Service Managers can only assign within their own department.
            // Admins may assign across departments — skip the dept check.
            $actor = $this->user();

            if ($actor !== null && $actor->hasRole(Role::FacilityServiceManager)) {
                if ($technician->department_id !== $ticket->department_id) {
                    $v->errors()->add(
                        'technician_id',
                        'The support technician must belong to the same department as the support request.'
                    );
                }
            }
        });
    }
}
