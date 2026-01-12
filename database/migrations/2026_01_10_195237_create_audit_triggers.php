<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Trigger Insert
        DB::unprepared('DROP TRIGGER IF EXISTS trg_audit_produk_insert');
        DB::unprepared('
            CREATE TRIGGER trg_audit_produk_insert
            AFTER INSERT ON products
            FOR EACH ROW
            BEGIN
                INSERT INTO log_audit (nama_tabel, id_record, aksi, keterangan, waktu)
                VALUES (\'products\', NEW.product_id, \'INSERT\', CONCAT(\'Menambah produk: \', NEW.name), NOW());
            END
        ');

        // 2. Trigger Update Stock Only
        DB::unprepared('DROP TRIGGER IF EXISTS trg_audit_stok_update');
        DB::unprepared('
            CREATE TRIGGER trg_audit_stok_update
            AFTER UPDATE ON products
            FOR EACH ROW
            BEGIN
                IF NEW.stock != OLD.stock THEN
                    INSERT INTO log_audit (nama_tabel, id_record, aksi, keterangan, waktu)
                    VALUES (\'products\', NEW.product_id, \'UPDATE\', CONCAT(\'Stok berubah dari \', OLD.stock, \' menjadi \', NEW.stock), NOW());
                END IF;
            END
        ');

        // 3. Trigger Delete
        DB::unprepared('DROP TRIGGER IF EXISTS trg_audit_produk_delete');
        DB::unprepared('
            CREATE TRIGGER trg_audit_produk_delete
            AFTER DELETE ON products
            FOR EACH ROW
            BEGIN
                INSERT INTO log_audit (nama_tabel, id_record, aksi, keterangan, waktu)
                VALUES (\'products\', OLD.product_id, \'DELETE\', CONCAT(\'Menghapus produk: \', OLD.name), NOW());
            END
        ');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS trg_audit_produk_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_audit_stok_update');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_audit_produk_delete');
    }
};
