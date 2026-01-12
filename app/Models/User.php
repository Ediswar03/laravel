<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    // 1. Sesuaikan Primary Key dengan gambar (user_id)
    protected $primaryKey = 'user_id';

    // 2. Daftarkan kolom yang boleh diisi (Sesuai gambar)
    protected $fillable = [
        'email',
        'password_hash', // Sesuai nama kolom di DB
        'phone_number',
        'is_active',
    ];

    // 3. Sembunyikan password_hash saat data user ditampilkan (keamanan)
    protected $hidden = [
        'password_hash',
        'remember_token',
    ];

    // 4. Override: Beri tahu Laravel bahwa password ada di kolom 'password_hash'
    // Ini PENTING agar fitur Auth Laravel mengerti kolom password Anda.
    public function getAuthPassword()
    {
        return $this->password_hash;
    }
}