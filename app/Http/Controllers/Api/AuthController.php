<?php

namespace App\Http\Controllers\Api;

use App\Helpers\PhoneHelper;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    use ApiResponseTrait;

    public function register(Request $request)
    {
        $request->merge([
            'phone_number' => PhoneHelper::normalize($request->input('phone_number', '')),
        ]);

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'phone_number' => 'required|string|max:20|unique:users,phone_number',
            'password' => 'required|string|min:6',
            'expo_push_token' => 'nullable|string|max:255',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'phone_number' => $validated['phone_number'],
            'password' => Hash::make($validated['password']),
            'role' => 'customer', // Dikunci otomatis sebagai customer
            'expo_push_token' => $validated['expo_push_token'] ?? null,
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return $this->successResponse([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'phone_number' => $user->phone_number,
                'role' => $user->role,
            ],
            'token' => $token,
        ], 'Registrasi berhasil', 201);
    }

    public function login(Request $request)
    {
        $request->merge([
            'phone_number' => PhoneHelper::normalize($request->input('phone_number', '')),
        ]);

        $validated = $request->validate([
            'phone_number' => 'required|string',
            'password' => 'required|string',
            'expo_push_token' => 'nullable|string|max:255',
        ]);

        $user = User::where('phone_number', $validated['phone_number'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'phone_number' => ['Nomor WhatsApp atau kata sandi salah.'],
            ]);
        }

        if (! empty($validated['expo_push_token'])) {
            $user->update(['expo_push_token' => $validated['expo_push_token']]);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return $this->successResponse([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'phone_number' => $user->phone_number,
                'role' => $user->role,
            ],
            'token' => $token,
        ], 'Login berhasil');
    }

    public function updatePushToken(Request $request)
    {
        $validated = $request->validate([
            'expo_push_token' => 'required|string|max:255',
        ]);

        $request->user()->update([
            'expo_push_token' => $validated['expo_push_token'],
        ]);

        return $this->successResponse(null, 'Push token berhasil diperbarui');
    }

    public function logout(Request $request)
    {
        $user = $request->user();
        $user->update(['expo_push_token' => null]);
        $user->currentAccessToken()->delete();

        return $this->successResponse(null, 'Logout berhasil');
    }
}
