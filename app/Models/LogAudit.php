<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LogAudit extends Model
{
    use HasFactory;

    protected $table = 'log_audit';
    public $timestamps = false;

    protected $fillable = [
        'nama_tabel',
        'id_record',
        'aksi',
        'keterangan',
        'user_pelaku',
        'waktu',
    ];
}
