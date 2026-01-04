<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class OrderController extends Controller
{
    /**
     * 1. LIHAT SEMUA ORDER (Milik User Login)
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $orders = Order::where('user_id', $user->user_id)
            ->with('items')
            // --- PERBAIKAN DI SINI ---
            // Ganti 'created_at' menjadi 'order_date' atau 'order_id'
            ->orderBy('order_date', 'desc') 
            // -------------------------
            ->get();

        return response()->json([
            'status' => true,
            'message' => 'Daftar Order Enterprise Ecommerce',
            'data' => $orders
        ], 200);
    }
    public function store(Request $request)
    {
        // --- A. Validasi Input ---
        $validator = Validator::make($request->all(), [
            'items'              => 'required|array',
            'items.*.product_id' => 'required|integer|exists:products,product_id', // Cek apakah produk ada di DB
            'items.*.variant_id' => 'required|integer', // WAJIB ADA (Sesuai error sebelumnya)
            'items.*.quantity'   => 'required|integer|min:1',
            'items.*.price'      => 'required|numeric',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        DB::beginTransaction();
        try {
            $user = $request->user();
            if (!$user) {
                return response()->json(['message' => 'User tidak valid'], 401);
            }

            $generatedOrderNumber = 'ORD-' . date('Ymd') . '-' . rand(1000, 9999);

            // --- B. Simpan Header Order ---
            // Total amount 0 dulu, nanti diupdate
            $order = Order::create([
                'user_id'      => $user->user_id, 
                'order_number' => $generatedOrderNumber,
                'order_date'   => now(),
                'total_amount' => 0, 
                'status'       => 'Pending'
            ]);

            $realTotalAmount = 0;

            // --- C. Simpan Detail Items ---
            foreach ($request->items as $item) {
                
                // Hitung subtotal
                $subtotal = $item['quantity'] * $item['price'];
                $realTotalAmount += $subtotal;

                OrderItem::create([
                    'order_id'          => $order->order_id,
                    'product_id'        => $item['product_id'],
                    'variant_id'        => $item['variant_id'], // <--- PENTING: Masukkan Variant ID
                    'quantity'          => $item['quantity'],
                    'price_at_purchase' => $item['price'],
                    'subtotal'          => $subtotal
                ]);
            }

            // --- D. Update Total Asli ke Header ---
            $order->update(['total_amount' => $realTotalAmount]);

            DB::commit();
            
            return response()->json([
                'status' => true, 
                'message' => 'Order berhasil dibuat',
                'order_number' => $generatedOrderNumber,
                'total_amount' => $realTotalAmount
            ], 201);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'status' => false, 
                'message' => 'Gagal membuat order: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * 3. LAPORAN ADMIN (Order Bernilai Tinggi)
     */
    public function highValueOrders()
    {
        $orders = DB::table('orders')
            ->join('users', 'orders.user_id', '=', 'users.user_id')
            ->select('orders.order_id', 'orders.order_number', 'users.username', 'orders.total_amount')
            ->where('orders.total_amount', '>', function($query) {
                $query->select(DB::raw('AVG(total_amount)'))->from('orders');
            })
            ->orderBy('orders.total_amount', 'desc') // Urutkan dari yang termahal
            ->get();

        return response()->json([
            'status' => true,
            'message' => 'Laporan Order Bernilai Tinggi (Diatas Rata-rata)',
            'data' => $orders
        ]);
    }
    public function update(Request $request, $id)
    {
        // A. Validasi Input
        $validator = Validator::make($request->all(), [
            // Status boleh diubah
            'status'             => 'nullable|string|in:Pending,Paid,Shipped,Cancelled,Completed',
            
            // Items boleh diubah (opsional)
            'items'              => 'nullable|array',
            'items.*.product_id' => 'required_with:items|integer|exists:products,product_id',
            'items.*.variant_id' => 'required_with:items|integer|exists:product_variants,variant_id', // Pastikan variant valid
            'items.*.quantity'   => 'required_with:items|integer|min:1',
            'items.*.price'      => 'required_with:items|numeric',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        DB::beginTransaction();
        try {
            $user = $request->user();

            // B. Cari Order milik User tersebut
            $order = Order::where('user_id', $user->user_id)
                          ->where('order_id', $id)
                          ->first();

            if (!$order) {
                return response()->json(['message' => 'Order tidak ditemukan'], 404);
            }

            // C. Logika Update Items (Revisi Keranjang)
            if ($request->has('items')) {
                // Cegah edit jika status bukan Pending (misal sudah dikirim, tidak boleh edit barang)
                if ($order->status !== 'Pending') {
                    return response()->json([
                        'status' => false,
                        'message' => 'Pesanan tidak dapat diedit karena sudah diproses/dikirim'
                    ], 400);
                }

                // 1. Hapus semua item lama
                OrderItem::where('order_id', $order->order_id)->delete();

                // 2. Masukkan item baru & Hitung Ulang Total
                $newTotalAmount = 0;

                foreach ($request->items as $item) {
                    $subtotal = $item['quantity'] * $item['price'];
                    $newTotalAmount += $subtotal;

                    OrderItem::create([
                        'order_id'          => $order->order_id,
                        'product_id'        => $item['product_id'],
                        'variant_id'        => $item['variant_id'],
                        'quantity'          => $item['quantity'],
                        'price_at_purchase' => $item['price'],
                        'subtotal'          => $subtotal
                    ]);
                }

                // 3. Update Total di Header
                $order->total_amount = $newTotalAmount;
            }

            // D. Logika Update Status
            if ($request->has('status')) {
                $order->status = $request->status;
            }

            $order->save(); // Simpan perubahan header
            
            DB::commit();

            // Refresh data untuk response
            // Kita load ulang items-nya agar data balikan lengkap
            $order = Order::with('items')->find($order->order_id);

            return response()->json([
                'status' => true,
                'message' => 'Order berhasil diperbarui',
                'data' => $order
            ]);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'status' => false, 
                'message' => 'Gagal update order: ' . $e->getMessage()
            ], 500);
        }
    }
}