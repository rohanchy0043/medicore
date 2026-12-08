<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string'], 'device_name' => ['nullable', 'string', 'max:120']]);
        $user = User::with('role')->where('email', $data['email'])->where('is_active', true)->first();
        if (! $user || ! $user->role || ! Hash::check($data['password'], $user->password)) { return response()->json(['message' => 'Invalid credentials.'], 422); }
        return response()->json(['data' => ['token' => $user->createToken($data['device_name'] ?? 'api')->plainTextToken, 'user' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'role' => $user->role?->name]]]);
    }
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();
        return response()->json(['data' => ['message' => 'Signed out.']]);
    }
    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load('role');
        return response()->json(['data' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'phone' => $user->phone, 'role' => $user->role?->name]]);
    }
}
