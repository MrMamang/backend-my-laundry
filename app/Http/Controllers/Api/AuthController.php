<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone_number' => ['required', 'string', 'min:8', 'max:20'],
            'password' => ['required', 'string', 'min:6'],
            'expo_push_token' => ['nullable', 'string', 'max:255'],
        ]);

        $normalizedPhone = User::normalizePhone($validated['phone_number']);
        if (User::where('phone_number', $normalizedPhone)->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Nomor WhatsApp sudah terdaftar.',
                'errors' => ['phone_number' => ['Nomor WhatsApp sudah terdaftar.']],
            ], 422);
        }

        $user = User::create([
            'name' => $validated['name'],
            'phone_number' => $normalizedPhone,
            'password' => $validated['password'],
            'role' => 'customer',
            'expo_push_token' => $validated['expo_push_token'] ?? null,
        ]);

        $token = $user->createToken('mobile-app')->plainTextToken;

        return response()->json([
            'status' => 'success',
            'message' => 'Registrasi berhasil.',
            'data' => [
                'user' => $user,
                'token' => $token,
            ],
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone_number' => ['required', 'string'],
            'password' => ['required', 'string'],
            'expo_push_token' => ['nullable', 'string', 'max:255'],
        ]);

        $normalizedPhone = User::normalizePhone($validated['phone_number']);
        $user = User::where('phone_number', $normalizedPhone)->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Nomor WhatsApp atau kata sandi salah.',
                'errors' => ['phone_number' => ['Nomor WhatsApp atau kata sandi salah.']],
            ], 422);
        }

        if (! empty($validated['expo_push_token'])) {
            $user->update(['expo_push_token' => $validated['expo_push_token']]);
        }

        $token = $user->createToken('mobile-app')->plainTextToken;

        return response()->json([
            'status' => 'success',
            'message' => 'Login berhasil.',
            'data' => [
                'user' => $user->fresh(),
                'token' => $token,
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user) {
            $user->currentAccessToken()?->delete();
            $user->update(['expo_push_token' => null]);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Logout berhasil.',
            'data' => null,
        ]);
    }
}
