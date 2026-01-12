<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    // 1. Definisikan nama tabel (jika tidak jamak standar)
    protected $table = 'products';

    // 2. PENTING: Definisikan Primary Key karena di SQL Anda namanya 'product_id'
    protected $primaryKey = 'product_id';

    public $timestamps = false;
    // 3. Kolom yang boleh diisi (berdasarkan struktur tabel Anda)
    protected $fillable = [
        'seller_id',
        'name',
        'description',
        'base_price',
        'stock',
        'is_published'
    ];
}