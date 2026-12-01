<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Role;
use App\Models\Shop;
use App\Models\User;
use App\Models\VendorProfile;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $isProduction = app()->environment('production');
        $adminEmail = env('ADMIN_EMAIL', $isProduction ? null : 'admin@koracart.local');
        $adminPassword = env('ADMIN_PASSWORD', $isProduction ? null : 'ChangeMeImmediately123!');

        if ($isProduction && (!$adminEmail || !$adminPassword || !filter_var($adminEmail, FILTER_VALIDATE_EMAIL) || strlen($adminPassword) < 12)) {
            throw new \RuntimeException('Production seeding requires a valid ADMIN_EMAIL and an ADMIN_PASSWORD of at least 12 characters.');
        }

        foreach ([
            ['name' => 'Administrator', 'slug' => 'admin'],
            ['name' => 'Customer', 'slug' => 'customer'],
            ['name' => 'Vendor', 'slug' => 'vendor'],
            ['name' => 'Delivery Personnel', 'slug' => 'delivery'],
        ] as $role) {
            Role::firstOrCreate(['slug' => $role['slug']], ['name' => $role['name']]);
        }

        $admin = User::firstOrCreate(['email' => $adminEmail], [
            'name' => env('ADMIN_NAME', 'KoraCart Administrator'),
            'password' => Hash::make($adminPassword),
            'is_active' => true,
        ]);
        $admin->assignRole('admin');

        $categories = [
            ['name' => 'Electronics', 'slug' => 'electronics', 'sort_order' => 1],
            ['name' => 'Fashion', 'slug' => 'fashion', 'sort_order' => 2],
            ['name' => 'Home & Living', 'slug' => 'home-living', 'sort_order' => 3],
            ['name' => 'Beauty & Health', 'slug' => 'beauty-health', 'sort_order' => 4],
            ['name' => 'Groceries', 'slug' => 'groceries', 'sort_order' => 5],
            ['name' => 'Sports & Fitness', 'slug' => 'sports-fitness', 'sort_order' => 6],
            ['name' => 'Books & Stationery', 'slug' => 'books-stationery', 'sort_order' => 7],
        ];
        foreach ($categories as $category) {
            Category::firstOrCreate(['slug' => $category['slug']], $category + ['is_active' => true]);
        }

        if (!filter_var(env('SEED_DEMO_DATA', true), FILTER_VALIDATE_BOOLEAN)) {
            return;
        }

        $seller = User::firstOrCreate(['email' => 'seller@koracart.local'], [
            'name' => 'KoraCart Demo Seller',
            'phone' => '08000000000',
            'password' => Hash::make('DemoSeller123!'),
            'is_active' => true,
        ]);
        $seller->assignRole('customer');
        $seller->assignRole('vendor');

        $vendor = VendorProfile::firstOrCreate(['user_id' => $seller->id], [
            'business_name' => 'Everyday Finds Store',
            'business_phone' => '08000000000',
            'description' => 'A demonstration shop for the KoraCart marketplace.',
            'status' => 'approved',
            'submitted_at' => now(),
            'reviewed_at' => now(),
            'reviewed_by' => $admin->id,
        ]);
        $shop = Shop::firstOrCreate(['vendor_id' => $vendor->id], [
            'name' => 'Everyday Finds',
            'slug' => 'everyday-finds',
            'description' => 'Useful products for everyday life.',
            'status' => 'active',
        ]);

        $demoProducts = [
            ['name' => 'Wireless Headphones', 'slug' => 'wireless-headphones-demo', 'category' => 'electronics', 'price_kobo' => 18500000, 'stock_quantity' => 18, 'description' => 'Comfortable wireless headphones with clear sound and long battery life.', 'image' => 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e'],
            ['name' => 'Classic Everyday Shirt', 'slug' => 'classic-everyday-shirt-demo', 'category' => 'fashion', 'price_kobo' => 950000, 'stock_quantity' => 35, 'description' => 'A versatile everyday shirt made for comfort and easy styling.', 'image' => 'https://images.unsplash.com/photo-1598033129183-c4f50c736f10'],
            ['name' => 'Minimal Table Lamp', 'slug' => 'minimal-table-lamp-demo', 'category' => 'home-living', 'price_kobo' => 1250000, 'stock_quantity' => 12, 'description' => 'A clean, modern lamp for your bedside table or reading corner.', 'image' => 'https://images.unsplash.com/photo-1507473885765-e6ed057f782c'],
            ['name' => 'Daily Care Skincare Set', 'slug' => 'daily-care-skincare-set-demo', 'category' => 'beauty-health', 'price_kobo' => 3200000, 'stock_quantity' => 20, 'description' => 'A simple daily skincare set for a fresh and comfortable routine.', 'image' => 'https://images.unsplash.com/photo-1608248543803-ba4f8c70ae0b'],
            ['name' => 'Home Workout Dumbbells', 'slug' => 'home-workout-dumbbells-demo', 'category' => 'sports-fitness', 'price_kobo' => 4500000, 'stock_quantity' => 9, 'description' => 'Compact strength-training equipment for home workouts.', 'image' => 'https://images.unsplash.com/photo-1583454110551-21f2fa2afe61'],
            ['name' => 'Creative Notebook Set', 'slug' => 'creative-notebook-set-demo', 'category' => 'books-stationery', 'price_kobo' => 650000, 'stock_quantity' => 50, 'description' => 'A practical notebook set for planning, study and everyday notes.', 'image' => 'https://images.unsplash.com/photo-1531346878377-a5be20888e57'],
        ];

        foreach ($demoProducts as $item) {
            $category = Category::where('slug', $item['category'])->first();
            $product = Product::firstOrCreate(['slug' => $item['slug']], [
                'shop_id' => $shop->id,
                'category_id' => $category?->id,
                'name' => $item['name'],
                'description' => $item['description'],
                'price_kobo' => $item['price_kobo'],
                'stock_quantity' => $item['stock_quantity'],
                'status' => 'active',
                'is_featured' => true,
            ]);
            ProductImage::firstOrCreate(['product_id' => $product->id], [
                'image_path' => $item['image'],
                'alt_text' => $item['name'],
                'sort_order' => 0,
            ]);
        }
    }
}
