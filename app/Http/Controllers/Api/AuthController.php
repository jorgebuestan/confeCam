<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Adherente;
use App\Models\Socio;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['sometimes', 'string', 'max:100'],
        ]);

        $key = Str::lower($request->input('email')) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return response()->json([
                'message' => 'Too many attempts. Try again in ' . RateLimiter::availableIn($key) . 's',
            ], 429);
        }

        $email = Str::lower($request->input('email'));
        $password = $request->input('password');

        [$user, $type] = $this->resolveAuthenticatable($email);

        if (! $user || ! $this->checkPasswordAndRehash($user, $password)) {
            RateLimiter::hit($key, 60);
            return response()->json(['message' => __('auth.failed')], 401);
        }

        RateLimiter::clear($key);

        $device = $request->input('device_name', 'socio-mobile');
        $scope = $type === 'adherente' ? ['read:adherente'] : ['read:socio'];

        $token = $user->createToken($device, $scope)->plainTextToken;

        return response()->json([
            'data' => $this->buildUserPayload($user, $type),
            'tipo' => $type,
            'token_type' => 'Bearer',
            'token' => $token,
        ]);
    }

    private function resolveAuthenticatable(string $email): array
    {
        $socio = Socio::whereRaw('LOWER(correo) = ?', [$email])->first();
        if ($socio) {
            return [$socio, 'socio'];
        }

        $adherente = Adherente::whereRaw('LOWER(correo) = ?', [$email])->first();
        if ($adherente) {
            return [$adherente, 'adherente'];
        }

        return [null, null];
    }

    private function checkPasswordAndRehash($user, string $provided): bool
    {
        $stored = (string) $user->password;

        if (Hash::check($provided, $stored)) {
            if (Hash::needsRehash($stored)) {
                $user->password = Hash::make($provided);
                $user->save();
            }

            return true;
        }

        return false;
    }

    private function buildUserPayload($user, string $type): array
    {
        $payload = [
            'id' => $user->id,
            'correo' => $user->correo,
        ];

        if ($type === 'socio') {
            $payload['razon_social'] = $user->razon_social;
            $payload['logo'] = $user->logo;
        } else {
            $payload['nombres'] = $user->nombres;
            $payload['apellidos'] = $user->apellidos;
            $payload['foto'] = $user->foto;
        }

        return $payload;
    }
}
