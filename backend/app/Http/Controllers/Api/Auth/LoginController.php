<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Auth;

use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;

class LoginController extends Controller
{
    public function __invoke(LoginRequest $request): JsonResponse
    {
        $data = $request->validated();

        /** @var User|null $user */
        $user = User::where('email', $data['email'])->first();

        if ($user === null || ! Hash::check($data['password'], $user->password)) {
            if ($user !== null) {
                $user->increment('failed_attempts');
                if ($user->failed_attempts >= 5) {
                    $user->locked_until = now()->addMinutes(30);
                    $user->save();
                }
            }

            return response()->json(['message' => 'Invalid credentials.'], 401);
        }

        if ($user->isLocked()) {
            return response()->json([
                'message'      => 'Account is temporarily locked.',
                'locked_until' => $user->locked_until,
            ], 423);
        }

        if (! $user->is_active) {
            return response()->json(['message' => 'Account is deactivated.'], 403);
        }

        // Reset failed attempts on successful login.
        $user->failed_attempts = 0;
        $user->locked_until    = null;
        $user->save();

        $token = $user->createToken('api')->plainTextToken;

        return response()->json([
            'user'  => [
                'id'            => $user->id,
                'university_id' => $user->university_id,
                'full_name'     => $user->full_name,
                'email'         => $user->email,
                'role'          => $user->role->value,
                'department_id' => $user->department_id,
                'is_active'     => $user->is_active,
            ],
            'token' => $token,
        ]);
    }
}
