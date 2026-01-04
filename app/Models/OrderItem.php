<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    use HasFactory;

    // 1. Konfigurasi Tabel
    protected $table = 'order_items';
    protected $primaryKey = 'order_item_id';
    public $timestamps = false; 

    // 2. Kolom yang boleh diisi (Mass Assignment)
    protected $fillable = [
        'order_id',
        'product_id',
        'variant_id',        // Wajib ada (sesuai error sebelumnya)
        'quantity',
        'price_at_purchase', // Nama kolom harga di DB (sesuai controller)
        'subtotal'
    ];

    // ================= RELASI (RELATIONSHIPS) =================

    /**
     * Relasi ke Tabel Order (Header)
     * $orderItem->order
     */
    public function order()
    {
        // --- PERBAIKAN DI SINI ---
        // Harus ke Model 'Order', BUKAN 'OrderController'
        return $this->belongsTo(Order::class, 'order_id', 'order_id');
    }

    /**
     * Relasi ke Tabel Product (Barang)
     * $orderItem->product->product_name
     */
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id', 'product_id');
    }

    /**
     * Relasi ke Tabel Product Variant (Varian seperti Warna/Ukuran)
     * $orderItem->variant->variant_name
     */
    public function variant()
    {
        // Pastikan Anda sudah membuat file Model 'ProductVariant.php'
        return $this->belongsTo(ProductVariant::class, 'variant_id', 'variant_id');
    }
}