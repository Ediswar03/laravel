<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
// Import Controller
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// =================================================================
// 1. ROUTE PUBLIC (Bisa diakses Tanpa Login)
// =================================================================

// A. Solusi Error "Route [login] not defined"
// Route ini hanya penampung jika user belum login & Laravel mencoba redirect.
Route::get('/login', function () {
    return response()->json([
        'status' => false,
        'message' => 'Akses Ditolak. Silakan login terlebih dahulu (Bearer Token tidak valid).'
    ], 401);
})->name('login');

// B. Authentication
Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']); // (Opsional) Jika Anda punya fitur register

// C. Product (Read Only) 
// Tamu boleh melihat produk tanpa harus login
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{id}', [ProductController::class, 'show']);


// =================================================================
// 2. ROUTE PROTECTED (Wajib Login & Pakai Token Bearer)
// =================================================================
Route::middleware('auth:sanctum')->group(function () {

    // --- User Profile & Logout ---
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
    Route::post('/logout', [AuthController::class, 'logout']); // (Opsional) Tambahkan method logout di AuthController


    // --- Modul 1: Product (Create, Update, Delete) ---
    // Hanya user login (atau admin) yang boleh utak-atik data
    Route::post('/products', [ProductController::class, 'store']);
    Route::put('/products/{id}', [ProductController::class, 'update']);
    Route::delete('/products/{id}', [ProductController::class, 'destroy']);


    // --- Modul 2: Categories ---
    // Menggunakan apiResource (Otomatis handle index, store, show, update, destroy)
    Route::apiResource('categories', CategoryController::class);


    // --- Modul 3: Orders (Transaksi) ---
    // PENTING: Urutan route sangat berpengaruh!
    
    // 1. Route Khusus (Static) ditaruh PALING ATAS
    Route::get('/orders/high-value', [OrderController::class, 'highValueOrders']);

    // 2. Route Umum
    Route::get('/orders', [OrderController::class, 'index']);
    Route::post('/orders', [OrderController::class, 'store']);
    
    // 3. Route dengan Parameter Dinamis ({id}) ditaruh PALING BAWAH
    // Agar "high-value" tidak dianggap sebagai "id"
    Route::get('/orders/{id}', [OrderController::class, 'show']);   // Lihat detail order
    Route::put('/orders/{id}', [OrderController::class, 'update']); // Update status/revisi
    Route::delete('/orders/{id}', [OrderController::class, 'destroy']); // Hapus order

});