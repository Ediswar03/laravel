<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;
    protected $table = 'orders';
    protected $primaryKey = 'order_id'; // Sesuaikan dengan SQL Anda
    public $timestamps = false;
    protected $fillable = [
        'user_id',
        'order_date',
        'total_amount',
        'status',
        'order_number'
    ];
    // Di app/Models/Order.php
public function items()
{
    return $this->hasMany(OrderItem::class, 'order_id', 'order_id');
}
}
