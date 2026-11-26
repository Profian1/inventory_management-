<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        // [category, name, sku, buying_price, selling_price, stock_qty, reorder_level]
        $products = [
            // Routers
            ['Routers', 'TP-Link Archer C6 Router', 'ROU-0001', 2800, 3800, 15, 5],
            ['Routers', 'D-Link DIR-615 Router', 'ROU-0002', 1500, 2200, 3, 5],
            ['Routers', 'Tenda F3 Router', 'ROU-0003', 900, 1500, 20, 5],
            ['Routers', 'Mercusys MW305R Router', 'ROU-0004', 700, 1200, 4, 5],

            // Electronics
            ['Electronics', 'Vitron 32" Smart TV', 'ELE-0001', 12000, 15000, 8, 3],
            ['Electronics', 'Samsung 43" Smart TV', 'ELE-0002', 30000, 38000, 5, 2],
            ['Electronics', 'Sony FM Radio', 'ELE-0003', 2500, 3500, 2, 4],
            ['Electronics', 'GOtv Digital Decoder', 'ELE-0004', 1800, 2600, 10, 5],

            // Accessories
            ['Accessories', 'USB Type-C Charger', 'ACC-0001', 200, 400, 50, 10],
            ['Accessories', 'Wired Earphones', 'ACC-0002', 150, 300, 3, 8],
            ['Accessories', 'Wireless Mouse', 'ACC-0003', 800, 1300, 12, 5],
            ['Accessories', '10000mAh Power Bank', 'ACC-0004', 1200, 1900, 7, 5],

            // Appliances
            ['Appliances', 'Electric Kettle 1.8L', 'APP-0001', 900, 1500, 6, 5],
            ['Appliances', 'Table Blender', 'APP-0002', 2200, 3200, 4, 5],
            ['Appliances', 'Steam Iron', 'APP-0003', 1300, 2000, 9, 5],
            ['Appliances', 'Microwave Oven 20L', 'APP-0004', 9000, 12000, 5, 2],

            // Cables
            ['Cables', 'HDMI Cable 2m', 'CAB-0001', 300, 600, 40, 10],
            ['Cables', 'Micro USB Cable', 'CAB-0002', 100, 250, 3, 8],
            ['Cables', 'Network Cable 5m', 'CAB-0003', 200, 450, 25, 8],
            ['Cables', 'Power Extension Cable', 'CAB-0004', 500, 900, 2, 5],
        ];

        foreach ($products as $data) {
            [$categoryName, $name, $sku, $buyingPrice, $sellingPrice, $stockQty, $reorderLevel] = $data;

            $category = Category::where('name', $categoryName)->first();

            Product::updateOrCreate(
                ['sku' => $sku],
                [
                    'category_id' => $category->id,
                    'name' => $name,
                    'buying_price' => $buyingPrice,
                    'selling_price' => $sellingPrice,
                    'stock_qty' => $stockQty,
                    'reorder_level' => $reorderLevel,
                    'is_active' => true,
                ]
            );
        }
    }
}
