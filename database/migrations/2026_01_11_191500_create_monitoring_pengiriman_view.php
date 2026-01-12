<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::unprepared("
            CREATE OR REPLACE VIEW v_monitoring_pengiriman AS
            SELECT 
                p.order_id,
                p.user_id,
                p.order_number,
                u.username,
                p.total_amount,
                p.status AS status_pesanan,
                s.tracking_number,
                s.status AS status_pengiriman,
                s.estimated_arrival
            FROM orders p
            JOIN users u ON p.user_id = u.user_id
            LEFT JOIN shippings s ON p.order_id = s.order_id
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::unprepared("DROP VIEW IF EXISTS v_monitoring_pengiriman");
    }
};
