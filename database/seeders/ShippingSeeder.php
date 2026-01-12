<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ShippingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $order = \App\Models\Order::first();

        if ($order) {
            \App\Models\Shipping::create([
                'order_id' => $order->order_id,
                'tracking_number' => 'JNE-' . rand(100000, 999999),
                'status' => 'Shipped',
                'shipped_at' => now(),
                'estimated_arrival' => now()->addDays(3)
            ]);
            $this->command->info("Data Shipping berhasil dibuat untuk Order ID: " . $order->order_id);
        } else {
            $this->command->warn("Tidak ada Order yang ditemukan. Buat Order terlebih dahulu sebelum menjalankan Seeder ini.");
        }
    }
}
