<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ShippingController extends Controller
{
    /**
     * Shipping Monitoring - Mengambil data pengiriman
     * Endpoint: GET /api/shipping-monitoring
     */
    public function monitor(Request $request)
    {
        $user = $request->user();

        // Coba ambil dari VIEW jika ada
        try {
            $shippingData = DB::table('v_monitoring_pengiriman')
                ->where('user_id', $user->user_id)
                ->get();

            if ($shippingData->isNotEmpty()) {
                return response()->json([
                    'status' => true,
                    'message' => 'Data Shipping Monitoring (dari VIEW)',
                    'data' => $shippingData
                ], 200);
            }
        } catch (\Exception $e) {
            // VIEW tidak ada, gunakan query biasa
        }

        // Fallback: Ambil order dengan status terkait pengiriman
        $orders = Order::where('user_id', $user->user_id)
            ->whereIn('status', ['Shipped', 'Processing', 'Paid', 'Completed'])
            ->with('items.product')
            ->orderBy('order_date', 'desc')
            ->get()
            ->map(function ($order) {
                return [
                    'order_id' => $order->order_id,
                    'order_number' => $order->order_number,
                    'order_date' => $order->order_date,
                    'status' => $order->status,
                    'total_amount' => $order->total_amount,
                    'items_count' => $order->items->count(),
                    'shipping_status' => $this->getShippingStatus($order->status)
                ];
            });

        return response()->json([
            'status' => true,
            'message' => 'Data Shipping Monitoring',
            'data' => $orders
        ], 200);
    }

    /**
     * Helper: Mendapatkan status pengiriman berdasarkan status order
     */
    private function getShippingStatus($orderStatus)
    {
        $statusMap = [
            'Pending' => 'Menunggu Pembayaran',
            'Paid' => 'Menunggu Pengiriman',
            'Processing' => 'Sedang Diproses',
            'Shipped' => 'Dalam Pengiriman',
            'Completed' => 'Diterima'
        ];

        return $statusMap[$orderStatus] ?? 'Unknown';
    }
}
