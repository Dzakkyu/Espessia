<?php

namespace Database\Seeders;

use App\Models\FreezerDevice;
use App\Models\Product;
use App\Models\Topping;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $seller = User::updateOrCreate(['email' => 'admin@espessia.com'], ['name' => 'Admin Espessia', 'phone' => '081234567890', 'role' => 'penjual', 'password' => 'admin123']);
        FreezerDevice::updateOrCreate(
            ['serial_number' => 'ESP32-FREEZER-01'],
            [
                'user_id' => $seller->id,
                'name' => 'Freezer Utama',
                'api_token_hash' => hash('sha256', 'espessia-demo-freezer-token'),
                'target_temperature' => -12,
                'hysteresis' => 1.5,
                'is_online' => false,
            ]
        );
        User::updateOrCreate(['email' => 'budi@gmail.com'], ['name' => 'Budi Santoso', 'phone' => '081234567891', 'role' => 'pembeli', 'password' => 'budi123']);

        foreach ([
            ['Chocolate', 'Cokelat klasik yang lembut dan kaya rasa.', 6000, '#74452f'],
            ['Neapolitan', 'Tiga rasa jadul dalam satu potongan.', 6500, '#e597a5'],
            ['Matcha', 'Teh hijau yang harum dan lembut.', 6500, '#7eaa78'],
            ['Strawberry', 'Stroberi segar, manis dan ceria.', 6000, '#ef8e9a'],
        ] as [$name, $description, $price, $color]) {
            Product::updateOrCreate(['flavor_name' => $name], ['description' => $description, 'base_price' => $price, 'color_hex' => $color, 'image_url' => '', 'is_available' => true]);
        }

        foreach ([
            ['Meses Cokelat', 'topping', 1000, '#51301e'], ['Kacang Sangrai', 'topping', 1000, '#c89754'], ['Remahan Oreo', 'topping', 1500, '#42322b'], ['Keju Parut', 'topping', 1500, '#f2c854'], ['Choco Chips', 'topping', 1000, '#59311e'], ['Saus Cokelat Lumer', 'sauce', 1500, '#59311e'], ['Saus Stroberi', 'sauce', 1500, '#e95e73'], ['Susu Kental Manis', 'sauce', 0, '#fff3d7'], ['Roti Pelangi', 'side', 2000, '#e98298'], ['Cone Waffle', 'side', 2000, '#c98d4d'], ['Biskuit Regal', 'side', 1500, '#be9761'],
        ] as [$name, $category, $price, $color]) {
            Topping::updateOrCreate(['topping_name' => $name], ['category' => $category, 'price' => $price, 'color_hex' => $color, 'image_url' => '', 'is_available' => true]);
        }
    }
}
