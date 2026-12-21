<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Seeder admin default bila belum ada (temuan audit R2)
        User::firstOrCreate(
            ['email' => 'admin@ecommerce.test'],
            [
                'name' => 'Administrator',
                'password' => Hash::make('admin123'),
                'role' => 'admin',
                'phone' => '081234567890',
            ]
        );

        User::firstOrCreate(
            ['email' => 'user@ecommerce.test'],
            [
                'name' => 'Demo User',
                'password' => Hash::make('user123'),
                'role' => 'user',
                'phone' => '081234567891',
            ]
        );

        // Demo users used by feature tests / local demo login.
        User::firstOrCreate(
            ['email' => 'admin@demo.com'],
            [
                'name' => 'Admin Demo',
                'password' => Hash::make('password123'),
                'role' => 'admin',
                'phone' => '081234567892',
            ]
        );

        User::firstOrCreate(
            ['email' => 'user@demo.com'],
            [
                'name' => 'User Demo',
                'password' => Hash::make('password123'),
                'role' => 'user',
                'phone' => '081234567893',
            ]
        );

        if (\App\Models\Category::count() === 0) {
            $cat = \App\Models\Category::create(['category_name' => 'Kaos Kaki', 'description' => 'Kategori default']);
            \App\Models\Product::create([
                'category_id' => $cat->id,
                'brand' => 'DRVN',
                'title' => 'Kaos Kaki Essential',
                'description' => 'Produk default untuk testing/demo.',
                'price' => 35000,
                'size' => json_encode(['M', 'L']),
                'stock' => 20,
                'weight' => 100,
            ]);
        }
    }
}
