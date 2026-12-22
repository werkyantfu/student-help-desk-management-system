<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Auth;

use App\Enums\Role;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;

class RegisterController extends Controller
{
    public function __invoke(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = User::create([
            'university_id' => $data['university_id'],
            'full_name'     => $data['full_name'],
            'email'         => $data['email'],
            'password'      => Hash::make($data['password']),
            'role'          => $data['role'] ?? Role::Student->value,
        ]);

        $token = $user->createToken('api')->plainTextToken;

        return response()->json([
            'user'  => $this->userResource($user),
            'token' => $token,
        ], 201);
    }

    /**
     * @return array<string, mixed>
     */
    private function userResource(User $user): array
    {
        return [
            'id'            => $user->id,
            'university_id' => $user->university_id,
            'full_name'     => $user->full_name,
            'email'         => $user->email,
            'role'          => $user->role->value,
            'is_active'     => $user->is_active,
        ];
    }
}
