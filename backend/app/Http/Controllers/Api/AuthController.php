<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = new User();
        $user->nim = $request->string('nim')->toString();
        $user->username = null;
        $user->name = $request->string('name')->toString();
        $user->password = Hash::make($request->string('password')->toString());
        $user->role = 'mahasiswa';

        try {
            $user->save();
        } catch (\Illuminate\Database\QueryException $exception) {
            $message = strtolower($exception->getMessage());
            if (str_contains($message, 'uq_users_nim')) {
                return $this->failure('NIM sudah terdaftar.', 'VALIDATION_ERROR', 422);
            }
            throw $exception;
        }

        return $this->success('Registrasi berhasil.', [
            'id' => $user->id,
            'nim' => $user->nim,
            'name' => $user->name,
            'role' => $user->role,
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $identifier = $request->string('identifier')->toString();
        $password = $request->string('password')->toString();

        $user = User::query()
            ->where(function ($query) use ($identifier) {
                $query->where(function ($nimQuery) use ($identifier) {
                    $nimQuery->where('nim', $identifier)
                        ->where('role', 'mahasiswa');
                })->orWhere(function ($usernameQuery) use ($identifier) {
                    $usernameQuery->where('username', $identifier)
                        ->whereIn('role', ['admin', 'panitia']);
                });
            })
            ->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            return $this->failure(
                'Identitas atau password tidak sesuai.',
                'UNAUTHENTICATED',
                401
            );
        }

        $personalAccessToken = $user->createToken('campusevent-api');
        $personalAccessToken->accessToken->expires_at = now()->addMinutes(480);
        $personalAccessToken->accessToken->save();

        if ($request->hasSession()) {
            Auth::guard('web')->login($user);
            $request->session()->regenerate();
        }

        return $this->success('Login berhasil.', [
            'token' => $personalAccessToken->plainTextToken,
            'expires_at' => $personalAccessToken->accessToken->expires_at->toIso8601String(),
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'role' => $user->role,
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        $token = $user->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        if ($request->bearerToken()) {
            $bearerToken = PersonalAccessToken::findToken($request->bearerToken());
            if ($bearerToken?->tokenable?->is($user)) {
                $bearerToken->delete();
            }
        }

        if ($request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return $this->success('Logout berhasil.');
    }
}
