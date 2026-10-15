<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LoginActivity;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string'], 'device_name' => ['nullable', 'string', 'max:120']]);
        $user = User::with('role')->where('email', $data['email'])->first();
        $valid = $user && $user->is_active && $user->role && $user->hasVerifiedEmail() && Hash::check($data['password'], $user->password);
        LoginActivity::create(['user_id' => $user?->id, 'email' => $data['email'], 'action' => 'login', 'succeeded' => (bool) $valid, 'ip_address' => $request->ip(), 'user_agent' => substr((string) $request->userAgent(), 0, 1000)]);
        if (! $valid) { return response()->json(['message' => 'Invalid credentials or unverified account.'], 422); }
        return response()->json(['data' => ['token' => $user->createToken($data['device_name'] ?? 'api')->plainTextToken, 'user' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'role' => $user->role?->name]]]);
    }
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();
        LoginActivity::create(['user_id' => $request->user()->id, 'email' => $request->user()->email, 'action' => 'logout', 'succeeded' => true, 'ip_address' => $request->ip(), 'user_agent' => substr((string) $request->userAgent(), 0, 1000)]);
        return response()->json(['data' => ['message' => 'Signed out.']]);
    }
    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load('role');
        return response()->json(['data' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'phone' => $user->phone, 'role' => $user->role?->name]]);
    }
}
