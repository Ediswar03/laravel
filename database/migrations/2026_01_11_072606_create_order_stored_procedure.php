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
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_buat_pesanan_enterprise');
        
        DB::unprepared("
            CREATE PROCEDURE sp_buat_pesanan_enterprise(
                IN p_user_id INT,
                IN p_product_id INT,
                IN p_quantity INT,
                OUT p_order_number VARCHAR(50),
                OUT p_total_price DECIMAL(15,2)
            )
            BEGIN
                DECLARE v_stock INT;
                DECLARE v_price DECIMAL(10,2);
                DECLARE v_order_id INT;
                DECLARE v_order_number VARCHAR(50);
                
                -- 1. Cek Stok dan Harga (dari tabel products)
                SELECT stock, base_price INTO v_stock, v_price FROM products WHERE product_id = p_product_id;
                
                IF v_stock IS NULL THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Produk tidak ditemukan';
                ELSEIF v_stock < p_quantity THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stok tidak mencukupi';
                ELSE
                    -- 2. Generate Order Number
                    SET v_order_number = CONCAT('ORD-', DATE_FORMAT(NOW(), '%Y%m%d'), '-', FLOOR(RAND() * 9000 + 1000));
                    SET p_order_number = v_order_number;
                    SET p_total_price = v_price * p_quantity;
                    
                    -- 3. Kurangi Stok pada tabel products
                    UPDATE products SET stock = stock - p_quantity WHERE product_id = p_product_id;
                    
                    -- 4. Insert Header Order (orders)
                    INSERT INTO orders (user_id, order_number, order_date, total_amount, status)
                    VALUES (p_user_id, v_order_number, NOW(), p_total_price, 'Pending');
                    
                    SET v_order_id = LAST_INSERT_ID();
                    
                    -- 5. Insert Item Order (order_items)
                    -- Perhatikan kolom: order_id, product_id, quantity, price_at_purchase, subtotal
                    -- variant_id dianggap nullable atau 0/1 jika required (diset NULL disini asumsi nullable)
                    INSERT INTO order_items (order_id, product_id, quantity, price_at_purchase, subtotal, variant_id)
                    VALUES (v_order_id, p_product_id, p_quantity, v_price, p_total_price, 1); -- Default variant_id 1
                END IF;
            END
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_buat_pesanan_enterprise');
    }
};
