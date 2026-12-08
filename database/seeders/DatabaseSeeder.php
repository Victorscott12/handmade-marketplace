<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Sample data so the whole team shares the same test data.
 * Run: php artisan migrate:fresh --seed
 *
 * All accounts use the password: password
 *   admin@example.com   (admin)
 *   seller@example.com  (seller, approved shop)
 *   seller2@example.com (seller, shop PENDING APPROVAL, so TV5 can test shop approval)
 *   buyer@example.com   (buyer)
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $base = ['email_verified_at' => $now, 'created_at' => $now, 'updated_at' => $now];

        // ---------- Accounts (DB::table is used so we don't depend on $fillable) ----------
        DB::table('users')->insert($base + [
            'name' => 'Administrator', 'email' => 'admin@example.com',
            'password' => Hash::make('password'), 'role' => 'admin',
        ]);

        $sellerId = DB::table('users')->insertGetId($base + [
            'name' => 'Artisan Minh Anh', 'email' => 'seller@example.com', 'phone' => '0901234567',
            'password' => Hash::make('password'), 'role' => 'seller',
        ]);

        $seller2Id = DB::table('users')->insertGetId($base + [
            'name' => 'Artisan Thu Hà', 'email' => 'seller2@example.com',
            'password' => Hash::make('password'), 'role' => 'seller',
        ]);

        DB::table('users')->insert($base + [
            'name' => 'Demo Customer', 'email' => 'buyer@example.com', 'phone' => '0912345678',
            'password' => Hash::make('password'), 'role' => 'buyer',
        ]);

        // ---------- Shops ----------
        $shopId = DB::table('shops')->insertGetId([
            'user_id' => $sellerId, 'name' => 'Minh Anh Pottery Studio', 'slug' => 'minh-anh-pottery-studio',
            'description' => 'Hand-shaped pottery finished with our own ash glazes.',
            'story' => 'More than 10 years of working in the Bát Tràng pottery village.',
            'phone' => '0901234567', 'address' => 'Bát Tràng, Gia Lâm, Hà Nội',
            'status' => 'approved', 'created_at' => $now, 'updated_at' => $now,
        ]);

        DB::table('shops')->insert([
            'user_id' => $seller2Id, 'name' => 'Thu Hà Knits', 'slug' => 'thu-ha-knits',
            'description' => 'Handmade crochet goods.', 'status' => 'pending',
            'created_at' => $now, 'updated_at' => $now,
        ]);

        // ---------- Categories ----------
        $categoryNames = [
            'Ceramics', 'Woodwork', 'Embroidery & Weaving', 'Handmade Jewelry',
            'Candles & Essential Oils', 'Paintings & Art', 'Leather Goods', 'Paper & Cards',
        ];

        $cat = [];
        foreach ($categoryNames as $i => $name) {
            $cat[$name] = DB::table('categories')->insertGetId([
                'name' => $name, 'slug' => Str::slug($name),
                'sort_order' => $i, 'is_active' => true,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        // ---------- Sample products (no images yet, so the "No image" placeholder is shown) ----------
        $products = [
            ['Blue-glazed ceramic vase', 'Ceramics', 450000, 12, 'Blue-glazed ceramic', '25cm tall'],
            ['Ash-glazed tea set', 'Ceramics', 320000, 8, 'Ash-glazed ceramic', '6 cups + 1 teapot'],
            ['Hand-painted lotus ceramic plate', 'Ceramics', 180000, 20, 'Porcelain', '22cm diameter'],
            ['Carved wooden box', 'Woodwork', 260000, 15, 'Rosewood', '15 x 10 x 6cm'],
            ['Hand-embroidered crane scarf', 'Embroidery & Weaving', 150000, 30, 'Mulberry silk', '50 x 50cm'],
            ['Engraved silver bracelet', 'Handmade Jewelry', 390000, 10, '925 silver', 'Custom size'],
            ['Soy wax scented candle', 'Candles & Essential Oils', 120000, 40, 'Soy wax, lemongrass essential oil', '200g'],
            ['Watercolor card on do paper', 'Paper & Cards', 45000, 100, 'Traditional do paper', '12 x 17cm'],
        ];

        foreach ($products as $i => [$name, $category, $price, $stock, $material, $dimensions]) {
            $productId = DB::table('products')->insertGetId([
                'shop_id' => $shopId,
                'category_id' => $cat[$category],
                'name' => $name,
                'slug' => Str::slug($name) . '-' . ($i + 1),
                'description' => "Sample product: {$name}. Entirely handmade, so each piece may vary slightly.",
                'price' => $price,
                'stock' => $stock,
                'material' => $material,
                'dimensions' => $dimensions,
                'processing_days' => 2,
                'status' => 'active',
                'created_at' => $now->copy()->subMinutes(count($products) - $i),
                'updated_at' => $now,
            ]);

            // Real product photo (free licence, see docs/IMAGE_CREDITS.md), copied to storage/app/public/products
            $photo = __DIR__ . '/images/handmade-' . ($i + 1) . '.jpg';
            if (is_file($photo)) {
                $path = 'products/handmade-' . ($i + 1) . '.jpg';
                Storage::disk('public')->put($path, file_get_contents($photo));
                DB::table('product_images')->insert([
                    'product_id' => $productId,
                    'path' => $path,
                    'is_primary' => true,
                    'sort_order' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }
}
