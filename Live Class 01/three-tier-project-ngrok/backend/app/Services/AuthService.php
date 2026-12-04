<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function __construct(
        private readonly AuditService $auditService
    ) {}

    /**
     * @param  array{name: string, email: string, phone?: string|null, password: string}  $data
     * @return array{user: User, token: string}
     */
    public function register(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => $data['password'],
                'status' => 'active',
            ]);

            $user->assignRole('student');

            $token = $user->createToken('student-api')->plainTextToken;

            $this->auditService->log('auth.register', $user, null, [
                'email' => $user->email,
            ]);

            return [
                'user' => $user->load('roles'),
                'token' => $token,
            ];
        });
    }

    /**
     * @param  array{email: string, password: string}  $credentials
     * @return array{user: User, token: string}
     */
    public function login(array $credentials, string $tokenName = 'student-api'): array
    {
        $user = User::query()->where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        if (! $user->isActive()) {
            throw ValidationException::withMessages([
                'email' => ['Your account is not active.'],
            ]);
        }

        $user->forceFill(['last_login_at' => now()])->save();

        $token = $user->createToken($tokenName)->plainTextToken;

        $this->auditService->log('auth.login', $user);

        return [
            'user' => $user->load('roles'),
            'token' => $token,
        ];
    }

    public function logout(User $user): void
    {
        $user->currentAccessToken()?->delete();

        $this->auditService->log('auth.logout', $user);
    }

    /**
     * @param  array{name?: string, phone?: string|null}  $data
     */
    public function updateProfile(User $user, array $data): User
    {
        $old = $user->only(['name', 'phone']);

        $user->fill(collect($data)->only(['name', 'phone'])->toArray())->save();

        $this->auditService->log('auth.profile_update', $user, $old, $user->only(['name', 'phone']));

        return $user->fresh()->load('roles');
    }
}
