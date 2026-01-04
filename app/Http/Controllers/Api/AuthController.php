<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function login(Request $request) {
    $user = User::where('email', $request->email)->first();

    // Verifikasi password (asumsi di DB password sudah di-hash atau plain text untuk tes)
    // Note: Di production wajib pakai Hash::check()
    if (!$user || $request->password != $user->password_hash) {
        return response()->json(['message' => 'Unauthorized'], 401);
    }

    $token = $user->createToken('auth_token')->plainTextToken;

    return response()->json([
        'message' => 'Login success',
        'access_token' => $token,
        'token_type' => 'Bearer'
    ]);
}
// Di dalam AuthController.php
public function logout(Request $request)
{
    // Hapus token yang sedang digunakan saat ini
    $request->user()->currentAccessToken()->delete();

    return response()->json([
        'status' => true,
        'message' => 'Logout Berhasil'
    ]);
}
}
