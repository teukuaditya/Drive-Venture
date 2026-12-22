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
        $admin = User::firstOrCreate(
            ['email' => 'admin@ecommerce.test'],
            [
                'name' => 'Administrator',
                'password' => Hash::make('admin123'),
                'phone' => '081234567890',
            ]
        );
        $admin->forceFill(['role' => 'admin'])->save();

        $user = User::firstOrCreate(
            ['email' => 'user@ecommerce.test'],
            [
                'name' => 'Demo User',
                'password' => Hash::make('user123'),
                'phone' => '081234567891',
            ]
        );
        $user->forceFill(['role' => 'user'])->save();

        // Demo users used by feature tests / local demo login.
        $adminDemo = User::firstOrCreate(
            ['email' => 'admin@demo.com'],
            [
                'name' => 'Admin Demo',
                'password' => Hash::make('password123'),
                'phone' => '081234567892',
            ]
        );
        $adminDemo->forceFill(['role' => 'admin'])->save();

        $userDemo = User::firstOrCreate(
            ['email' => 'user@demo.com'],
            [
                'name' => 'User Demo',
                'password' => Hash::make('password123'),
                'phone' => '081234567893',
            ]
        );
        $userDemo->forceFill(['role' => 'user'])->save();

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
