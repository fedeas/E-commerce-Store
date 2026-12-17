<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Fills an empty store with a small demo catalog: categories, fictional brands,
 * products with prices and images, featured products and two offers.
 *
 * php artisan db:seed --class=DemoCatalogSeeder
 */
class DemoCatalogSeeder extends Seeder
{
    /**
     * Category slug => [image file, title, retail price (incl. VAT)][]
     */
    private const CATALOG = [
        'laptops' => [
            ['p1', 'Nordtek Air 14 Laptop, 16GB RAM, 512GB SSD', 899],
            ['p2', 'Voltra Pro 16 Laptop, Core i7, 32GB RAM', 1499],
            ['p3', 'Kestrel Book 13 Ultrabook', 749],
            ['p4', 'Orbis Gamer 15 Laptop, RTX 4060', 1299],
        ],
        'monitors' => [
            ['p5', 'Lumen 27" QHD IPS Monitor 165Hz', 279],
            ['p6', 'Arcwave 32" 4K Monitor USB-C', 449],
            ['p7', 'Nordtek 24" Full HD Office Monitor', 129],
        ],
        'audio' => [
            ['p8', 'Arcwave Studio Wireless Headphones ANC', 189],
            ['p9', 'Voltra Pulse Gaming Headset', 79],
            ['p10', 'Lumen Desk Speakers 2.0, 40W', 99],
            ['p11', 'Orbis Bookshelf Speakers BT', 149],
        ],
        'peripherals' => [
            ['p12', 'Kestrel Mechanical Keyboard TKL RGB', 89],
            ['p13', 'Nordtek Wireless Keyboard Slim', 39],
            ['p14', 'Voltra Ergo Wireless Mouse', 35],
            ['p15', 'Orbis Pro Gaming Mouse 26K DPI', 59],
        ],
        'networking' => [
            ['p16', 'Arcwave Wi-Fi 7 Router AX9000', 229],
            ['p17', 'Kestrel Mesh Wi-Fi 6 System (3-pack)', 199],
        ],
        'smartphones' => [
            ['p18', 'Orbis X5 Smartphone 256GB', 549],
            ['p19', 'Lumen A3 Smartphone 128GB', 279],
        ],
        'storage' => [
            ['p20', 'Voltra 2TB NVMe Gen4 SSD', 149],
            ['p21', 'Nordtek 1TB Portable SSD USB-C', 99],
        ],
    ];

    private const CATEGORY_NAMES = [
        'laptops' => 'Laptops',
        'monitors' => 'Monitors',
        'audio' => 'Audio',
        'peripherals' => 'Peripherals',
        'networking' => 'Networking',
        'smartphones' => 'Smartphones',
        'storage' => 'Storage',
    ];

    private const BRANDS = ['Nordtek', 'Voltra', 'Lumen', 'Arcwave', 'Kestrel', 'Orbis'];

    public function run(): void
    {
        if (DB::table('products')->exists()) {
            $this->command?->warn('Products already exist, so the demo catalog was not seeded.');

            return;
        }

        $now = now();

        $stockStatusId = DB::table('stock_statuses')->insertGetId([
            'name' => 'In stock',
            'is_available' => true,
            'is_purchasable' => true,
            'sort_order' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $categoryIds = [];
        foreach (array_keys(self::CATALOG) as $index => $slug) {
            $name = self::CATEGORY_NAMES[$slug];
            $categoryIds[$slug] = DB::table('categories')->insertGetId([
                'name' => $name,
                'slug' => $slug,
                'full_path' => $name,
                'level' => 0,
                'sort_order' => $index,
                'active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $brandIds = [];
        foreach (self::BRANDS as $index => $brand) {
            $brandIds[$brand] = DB::table('brands')->insertGetId([
                'name' => $brand,
                'slug' => Str::slug($brand),
                'active' => true,
                'sort_order' => $index,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $productIds = [];
        $position = 0;

        foreach (self::CATALOG as $categorySlug => $products) {
            foreach ($products as [$image, $title, $price]) {
                $brand = strtok($title, ' ');
                $imagePath = $this->storeImage($image);
                $createdAt = $now->copy()->subHours($position);

                $productId = DB::table('products')->insertGetId([
                    'code' => 'DM-' . (1000 + $position),
                    'mpn' => strtoupper(substr($brand, 0, 3)) . (2000 + $position * 7),
                    'title' => $title,
                    'slug' => Str::slug($title),
                    'brand_id' => $brandIds[$brand],
                    'category_id' => $categoryIds[$categorySlug],
                    'status' => 'active',
                    'vat_rate' => 19,
                    'short_description' => $title . '.',
                    'description' => '<p>' . e($title) . '. Demo product with generated artwork.</p>',
                    'image_path' => $imagePath,
                    'main_image' => $imagePath,
                    'quantity' => 2 + ($position * 7) % 38,
                    'stock_status_id' => $stockStatusId,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);

                DB::table('product_prices')->insert([
                    'product_id' => $productId,
                    'retail_inc_vat' => $price,
                    // Every fifth product is on sale.
                    'discount_inc_vat' => $position % 5 === 1 ? round($price * 0.85) : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                DB::table('product_images')->insert([
                    'product_id' => $productId,
                    'path' => $imagePath,
                    'source' => 'demo',
                    'sort_order' => 0,
                    'is_primary' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $productIds[] = ['id' => $productId, 'title' => $title, 'price' => $price];
                $position++;
            }
        }

        foreach (array_slice($productIds, 0, 8) as $index => $product) {
            DB::table('featured_products')->insert([
                'product_id' => $product['id'],
                'source' => 'manual',
                'is_active' => true,
                'sort_order' => $index,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        foreach ([$productIds[1], $productIds[8]] as $index => $product) {
            DB::table('shop_offers')->insert([
                'product_id' => $product['id'],
                'title' => $product['title'],
                'badge' => '-15%',
                'regular_price' => $product['price'],
                'offer_price' => round($product['price'] * 0.85),
                'discount_percent' => 15,
                'is_active' => true,
                'sort_order' => $index,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $this->command?->info(count($productIds) . ' demo products created.');
    }

    /**
     * Copies a bundled demo image to the public disk and returns its path there.
     */
    private function storeImage(string $name): ?string
    {
        $source = database_path("seeders/demo-images/{$name}.png");

        if (! is_file($source)) {
            return null;
        }

        $path = "demo/{$name}.png";
        Storage::disk('public')->put($path, file_get_contents($source));

        return $path;
    }
}
