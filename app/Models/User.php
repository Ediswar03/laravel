<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $primaryKey = 'user_id'; // Sesuaikan dengan SQL Anda
    
    protected $fillable = [
        'username', 'email', 'password_hash', // Sesuaikan nama kolom di tabel users
    ];
    
    // Laravel mengharapkan kolom password bernama 'password', 
    // jika di DB namanya 'password_hash', kita perlu aksesors/mutators atau sesuaikan config.
    // Untuk simplifikasi tutorial ini, kita asumsikan kolomnya 'password' atau kita mapping:
    public function getAuthPassword() {
        return $this->password_hash;
    }
}
