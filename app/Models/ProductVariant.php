<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductVariant extends Model
{
    use HasFactory;

    // 1. Konfigurasi Tabel
    protected $table = 'product_variants'; // Nama tabel di database
    protected $primaryKey = 'variant_id';  // Primary Key kustom
    public $timestamps = false;            // Ubah true jika ada created_at/updated_at

    // 2. Kolom yang boleh diisi (Sesuaikan dengan kolom di database Anda)
    protected $fillable = [
        'product_id',
        'sku_code',
        'size',
        'color',
        'additional_price',
    ];

    // ================= RELASI (RELATIONSHIPS) =================

    /**
     * Relasi: Varian ini milik SATU Produk Induk
     * Tipe: Belongs To
     */
    public function product()
    {
        // (Model Tujuan, FK di tabel ini, PK di tabel tujuan)
        return $this->belongsTo(Product::class, 'product_id', 'product_id');
    }

    /**
     * Relasi: Varian ini bisa ada di BANYAK Item Pesanan
     * Tipe: Has Many
     */
    public function orderItems()
    {
        // (Model Tujuan, FK di tabel tujuan, PK di tabel ini)
        return $this->hasMany(OrderItem::class, 'variant_id', 'variant_id');
    }
}