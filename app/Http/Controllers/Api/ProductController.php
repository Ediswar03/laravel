<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ProductController extends Controller
{
    public function index()
    {
        // Mengambil semua data dari tabel products
        $products = Product::all();

        // Mengembalikan response dalam format JSON
        return response()->json([
            'status' => true,
            'message' => 'Daftar Produk Enterprise Ecommerce',
            'data' => $products
        ], 200);
    }
    public function show($id)
    {
        // Mencari produk berdasarkan primary key (product_id)
        $product = Product::find($id);

        // Jika data tidak ditemukan
        if (!$product) {
            return response()->json([
                'status' => false,
                'message' => 'Produk tidak ditemukan',
                'data' => null
            ], 404); // 404 artinya Not Found
        }

        // Jika data ditemukan
        return response()->json([
            'status' => true,
            'message' => 'Detail Data Produk',
            'data' => $product
        ], 200);
    }
    public function store(Request $request)
    {
        // 1. Validasi Input
        $validator = Validator::make($request->all(), [
            'seller_id'     => 'required|integer', // Wajib ada karena Foreign Key
            'name'          => 'required|string|max:255',
            'base_price'    => 'required|numeric',
            'description'   => 'nullable|string',
            'is_published'  => 'boolean'
        ]);

        // 2. Jika validasi gagal, kembalikan pesan error
        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validasi Gagal',
                'errors'  => $validator->errors()
            ], 422);
        }

        // 3. Simpan data ke database
        // Pastikan $fillable di Model Product sudah diisi agar ini berfungsi
        $product = Product::create($request->all());

        // 4. Berikan respon sukses
        return response()->json([
            'status'  => true,
            'message' => 'Berhasil menambahkan produk baru',
            'data'    => $product
        ], 201); // 201 Created
    }
    public function update(Request $request, $id)
    {
        // 1. Cari data produk berdasarkan ID
        $product = Product::find($id);

        // 2. Jika data tidak ditemukan
        if (!$product) {
            return response()->json([
                'status' => false,
                'message' => 'Produk tidak ditemukan',
                'data' => null
            ], 404);
        }

        // 3. Validasi Input (Kita buat tidak 'required' agar bisa update sebagian saja)
        $validator = Validator::make($request->all(), [
            'seller_id'     => 'integer',
            'name'          => 'string|max:255',
            'base_price'    => 'numeric',
            'description'   => 'string',
            'is_published'  => 'boolean'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validasi Gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        // 4. Update data ke database
        // Method update() otomatis hanya mengupdate kolom yang dikirim di request
        $product->update($request->all());

        return response()->json([
            'status' => true,
            'message' => 'Berhasil update data produk',
            'data' => $product
        ], 200);
    }
    public function destroy($id)
    {
        // 1. Cari data produk berdasarkan ID
        $product = Product::find($id);

        // 2. Jika data tidak ditemukan
        if (!$product) {
            return response()->json([
                'status' => false,
                'message' => 'Produk tidak ditemukan',
                'data' => null
            ], 404);
        }

        // 3. Hapus data dari database
        $product->delete();

        return response()->json([
            'status' => true,
            'message' => 'Berhasil menghapus data produk',
            'data' => null
        ], 200);
    }
}