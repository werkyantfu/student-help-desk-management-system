<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Auth;

use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;

class LoginController extends Controller
{
    public function __invoke(LoginRequest $request): JsonResponse
    {
        $data = $request->validated();

        // Accept either an email address or a university_id in the `login` field.
        $login = $data['login'];
        $isEmail = filter_var($login, FILTER_VALIDATE_EMAIL) !== false;

        /** @var User|null $user */
        $user = $isEmail
            ? User::where('email', $login)->first()
            : User::where('university_id', $login)->first();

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

        if (! $user->is_active) {
            return response()->json(['message' => 'Account is deactivated.'], 403);
        }

        if ($user->isLocked()) {
            return response()->json([
                'message' => 'Account is temporarily locked.',
                'locked_until' => $user->locked_until,
            ], 423);
        }

        // Reset brute-force counters on successful login.
        $user->failed_attempts = 0;
        $user->locked_until = null;
        $user->save();

        $token = $user->createToken('api')->plainTextToken;

        $user->loadMissing('department');

        return response()->json([
            'user' => UserResource::make($user)->resolve(),
            'token' => $token,
        ]);
    }

    /**
     * Shared user payload shape used by login and /me.
     *
     * @return array<string, mixed>
     */
    public static function userPayload(User $user): array
    {
        return UserResource::make($user)->resolve();
    }
}
