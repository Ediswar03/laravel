<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CategoryController extends Controller
{
    public function index()
    {
        // Mengambil semua data dari tabel categories
        $Categories = Category::all();

        // Mengembalikan response dalam format JSON
        return response()->json([
            'status' => true,
            'message' => 'Daftar Kategori Enterprise Ecommerce',
            'data' => $Categories
        ], 200);
    }
    public function show($id)
    {
        // Mencari kategori berdasarkan primary key (category_id)
        $category = Category::find($id);

        // Jika data tidak ditemukan
        if (!$category) {
            return response()->json([
                'status' => false,
                'message' => 'Kategori tidak ditemukan',
                'data' => null
            ], 404); // 404 artinya Not Found
        }

        // Jika data ditemukan
        return response()->json([
            'status' => true,
            'message' => 'Detail Data Kategori',
            'data' => $category
        ], 200);
    }
    public function store(Request $request)
    {
        // 1. Validasi Input
        $validator = Validator::make($request->all(), [
            'parent_id' => 'nullable|integer|exists:categories,category_id',
            'category_name' => 'required|string|max:255',
            'slug'          => 'required|string|max:255|unique:categories,slug'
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
        $product = Category::create($request->all());

        // 4. Berikan respon sukses
        return response()->json([
            'status'  => true,
            'message' => 'Berhasil menambahkan kategori baru',
            'data'    => $product
        ], 201); // 201 Created
    }
    public function update(Request $request, $id)
    {
        // 1. Cari data kategori berdasarkan ID
        $category = Category::find($id);

        // 2. Jika data tidak ditemukan
        if (!$category) {
            return response()->json([
                'status' => false,
                'message' => 'Kategori tidak ditemukan',
                'data' => null
            ], 404);
        }

        // 3. Validasi Input (Kita buat tidak 'required' agar bisa update sebagian saja)
        $validator = Validator::make($request->all(), [
            'parent_id'   => 'integer', // Bisa null atau integer
            'category_name' => 'string|max:255',
            'slug'          => 'string|max:255|unique:categories,slug,' . $id // Unique kecuali untuk record ini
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
        $category->update($request->all());

        return response()->json([
            'status' => true,
            'message' => 'Berhasil update data kategori',
            'data' => $category
        ], 200);
    }
    public function destroy($id)
    {
        // 1. Cari data kategori berdasarkan ID
        $category = Category::find($id);

        // 2. Jika data tidak ditemukan
        if (!$category) {
            return response()->json([
                'status' => false,
                'message' => 'Kategori tidak ditemukan',
                'data' => null
            ], 404);
        }

        // 3. Hapus data dari database
        $category->delete();

        return response()->json([
            'status' => true,
            'message' => 'Berhasil menghapus data kategori',
            'data' => null
        ], 200);
    }
}
