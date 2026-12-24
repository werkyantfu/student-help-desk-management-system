<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Auth;

use App\Enums\Role;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class RegisterController extends Controller
{
    public function __invoke(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();

        // Self-registration is always Student. Only an admin can assign other roles
        // (via the admin user-management API), so we silently ignore any `role` value
        // supplied here rather than trusting client input.
        $user = User::create([
            'university_id' => $data['university_id'],
            'full_name'     => $data['full_name'],
            'email'         => $data['email'],
            'password'      => $data['password'], // cast to 'hashed' in User model
            'role'          => Role::Student,
            'is_active'     => true,
        ]);

        $token = $user->createToken('api')->plainTextToken;

        return response()->json([
            'user'  => UserResource::make($user)->resolve(),
            'token' => $token,
        ], 201);
    }
}
