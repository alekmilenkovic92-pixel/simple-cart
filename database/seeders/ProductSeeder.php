<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
     public function run(): void
    {
        Product::insert([
            ['name' => 'T-Shirt', 'price' => 19.99, 'quantity' => 25, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Hoodie', 'price' => 49.99, 'quantity' => 12, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Jacket', 'price' => 64.99, 'quantity' => 6,  'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Shirt', 'price' => 24.99, 'quantity' => 17,  'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Socks', 'price' => 4.99, 'quantity' => 50,  'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Jeans', 'price' => 14.99, 'quantity' => 4,  'created_at' => now(), 'updated_at' => now()],
        ]);
    }
}
