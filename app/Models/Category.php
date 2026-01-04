<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;
    protected $table = 'categories';
    protected $primaryKey = 'category_id'; // Sesuaikan dengan SQL Anda
    public $timestamps = false;
    protected $fillable = [
        'parent_id',
        'category_name',
        'slug'
    ];
}
