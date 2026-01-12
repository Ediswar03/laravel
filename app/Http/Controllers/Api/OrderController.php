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
        // 1. Cek format input
        // Jika format input adalah sederhana (product_id & jumlah) untuk mengetes Stored Procedure
        if ($request->has('product_id') && $request->has('jumlah')) {
            $validator = Validator::make($request->all(), [
                'product_id' => 'required|integer|exists:products,product_id',
                'jumlah'     => 'required|integer|min:1',
            ]);

            if ($validator->fails()) {
                return response()->json($validator->errors(), 422);
            }

            try {
                $user = $request->user();
                
                // Panggil Stored Procedure
                DB::statement("SET @order_number = '';");
                DB::statement("SET @total_price = 0;");
                
                DB::select("CALL sp_buat_pesanan_enterprise(?, ?, ?, @order_number, @total_price)", [
                    $user->user_id,
                    $request->product_id,
                    $request->jumlah
                ]);
                
                $results = DB::select("SELECT @order_number as order_number, @total_price as total_price");
                $orderNumber = $results[0]->order_number;
                $totalPrice = $results[0]->total_price;

                return response()->json([
                    'status' => true,
                    'message' => 'Order berhasil dibuat (via Stored Procedure)',
                    'order_number' => $orderNumber,
                    'total_amount' => $totalPrice
                ], 201);

            } catch (\Exception $e) {
                return response()->json([
                    'status' => false,
                    'message' => 'Gagal membuat order: ' . $e->getMessage()
                ], 400); // 400 karena biasanya error stok/validasi dari SQL
            }
        }

        // 2. Jika format input adalah array items (untuk transaksi massal)
        $validator = Validator::make($request->all(), [
            'items'              => 'required|array',
            'items.*.product_id' => 'required|integer|exists:products,product_id',
            'items.*.variant_id' => 'required|integer',
            'items.*.quantity'   => 'required|integer|min:1',
            'items.*.price'      => 'required|numeric',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        DB::beginTransaction();
        try {
            $user = $request->user();
            $generatedOrderNumber = 'ORD-' . date('Ymd') . '-' . rand(1000, 9999);

            $order = Order::create([
                'user_id'      => $user->user_id, 
                'order_number' => $generatedOrderNumber,
                'order_date'   => now(),
                'total_amount' => 0, 
                'status'       => 'Pending'
            ]);

            $realTotalAmount = 0;

            foreach ($request->items as $item) {
                // Update Stok secara manual jika tidak melalui SP
                $product = Product::find($item['product_id']);
                if ($product->stock < $item['quantity']) {
                    throw new \Exception("Stok produk '{$product->name}' tidak mencukupi");
                }
                $product->decrement('stock', $item['quantity']);

                $subtotal = $item['quantity'] * $item['price'];
                $realTotalAmount += $subtotal;

                OrderItem::create([
                    'order_id'          => $order->order_id,
                    'product_id'        => $item['product_id'],
                    'variant_id'        => $item['variant_id'],
                    'quantity'          => $item['quantity'],
                    'price_at_purchase' => $item['price'],
                    'subtotal'          => $subtotal
                ]);
            }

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
            ], 400);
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

    /**
     * 4. LIHAT DETAIL SATU ORDER
     */
    public function show(Request $request, $id)
    {
        $user = $request->user();

        // Cari order milik user yang login
        $order = Order::where('user_id', $user->user_id)
                      ->where('order_id', $id)
                      ->with('items.product', 'items.variant')
                      ->first();

        if (!$order) {
            return response()->json([
                'status' => false,
                'message' => 'Order tidak ditemukan'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'message' => 'Detail Order',
            'data' => $order
        ], 200);
    }

    /**
     * 5. HAPUS ORDER
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();

        // Cari order milik user yang login
        $order = Order::where('user_id', $user->user_id)
                      ->where('order_id', $id)
                      ->first();

        if (!$order) {
            return response()->json([
                'status' => false,
                'message' => 'Order tidak ditemukan'
            ], 404);
        }

        // Hanya bisa hapus order dengan status Pending
        if ($order->status !== 'Pending') {
            return response()->json([
                'status' => false,
                'message' => 'Hanya order dengan status Pending yang dapat dihapus'
            ], 400);
        }

        DB::beginTransaction();
        try {
            // Hapus semua order items terlebih dahulu
            OrderItem::where('order_id', $order->order_id)->delete();
            
            // Hapus order header
            $order->delete();

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Order berhasil dihapus'
            ], 200);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'status' => false,
                'message' => 'Gagal menghapus order: ' . $e->getMessage()
            ], 500);
        }
    }
}