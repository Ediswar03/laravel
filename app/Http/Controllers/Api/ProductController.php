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
        // Normalisasi Input: Support English field names (fallback)
        $data = $request->all();

        // Map 'name' -> 'nama_produk'
        if (!isset($data['nama_produk']) && isset($data['name'])) {
            $data['nama_produk'] = $data['name'];
        }
        // Map 'price' or 'base_price' -> 'harga'
        if (!isset($data['harga'])) {
            if (isset($data['price'])) {
                $data['harga'] = $data['price'];
            } elseif (isset($data['base_price'])) {
                $data['harga'] = $data['base_price'];
            }
        }
        // Map 'stock' -> 'stok'
        if (!isset($data['stok']) && isset($data['stock'])) {
            $data['stok'] = $data['stock'];
        }

        // Merge normalized data back to request so we can access it later
        $request->merge($data);

        // 1. Validasi Input sesuai gambar Postman
        $validator = Validator::make($data, [
            'seller_id'     => 'nullable|integer', // Optional, default ke 1 jika tidak ada
            'nama_produk'   => 'required|string|max:255',
            'harga'         => 'required|numeric',
            'stok'          => 'required|integer|min:0',
            'description'   => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validasi Gagal',
                'errors'  => $validator->errors()
            ], 422);
        }

        // 2. Simpan data ke database dengan pemetaan (mapping)
        $product = Product::create([
            'seller_id'    => $request->seller_id ?? 1,
            'name'         => $request->nama_produk,
            'base_price'   => $request->harga,
            'stock'        => $request->stok,
            'description'  => $request->description,
            'is_published' => true
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Berhasil menambahkan produk baru',
            'data'    => $product
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $product = Product::find($id);

        if (!$product) {
            return response()->json([
                'status' => false,
                'message' => 'Produk tidak ditemukan'
            ], 404);
        }

        // Normalisasi Input: Support English field names (fallback)
        $input = $request->all();

        // Map 'name' -> 'nama_produk'
        if (!isset($input['nama_produk']) && isset($input['name'])) {
            $input['nama_produk'] = $input['name'];
        }
        // Map 'price' or 'base_price' -> 'harga'
        if (!isset($input['harga'])) {
            if (isset($input['price'])) {
                $input['harga'] = $input['price'];
            } elseif (isset($input['base_price'])) {
                $input['harga'] = $input['base_price'];
            }
        }
        // Map 'stock' -> 'stok'
        if (!isset($input['stok']) && isset($input['stock'])) {
            $input['stok'] = $input['stock'];
        }

        $validator = Validator::make($input, [
            'nama_produk'   => 'string|max:255',
            'harga'         => 'numeric',
            'stok'          => 'integer|min:0',
            'description'   => 'string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validasi Gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        // Mapping update fields
        $data = [];
        if (isset($input['nama_produk'])) $data['name'] = $input['nama_produk'];
        if (isset($input['harga'])) $data['base_price'] = $input['harga'];
        if (isset($input['stok'])) $data['stock'] = $input['stok'];
        if (isset($input['description'])) $data['description'] = $input['description'];

        $product->update($data);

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