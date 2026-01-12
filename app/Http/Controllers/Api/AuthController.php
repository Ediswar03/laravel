<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        // Validasi (Hapus 'name' karena tidak ada di gambar tabel Anda)
        $validator = Validator::make($request->all(), [
            'email'        => 'required|email|unique:users,email',
            'password'     => 'required|min:8',
            'phone_number' => 'nullable|string|max:20' // Opsional
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        // Simpan ke Database sesuai nama kolom di gambar
        $user = User::create([
            'email'         => $request->email,
            // Petakan input 'password' ke kolom 'password_hash'
            'password_hash' => Hash::make($request->password), 
            'phone_number'  => $request->phone_number,
            'is_active'     => 1 // Default user aktif
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message'      => 'Register Berhasil',
            'data'         => $user,
            'access_token' => $token,
            'token_type'   => 'Bearer'
        ], 201);
    }

    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required'
        ]);

        $user = User::where('email', $request->email)->first();

        // 1. Cek apakah user ada
        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Email tidak terdaftar'
            ], 404);
        }

        // 2. Cek Password
        if (!Hash::check($request->password, $user->password_hash)) {
            return response()->json([
                'status' => false,
                'message' => 'Password salah'
            ], 401);
        }

        // 3. Buat Token
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'status'       => true,
            'message'      => 'Login success',
            'access_token' => $token,
            'token_type'   => 'Bearer'
        ], 200);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logout Berhasil']);
    }
}