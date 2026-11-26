<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Seeder;

class StockMovementSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@shop.test')->first();

        Product::all()->each(function (Product $product) use ($admin) {
            StockMovement::firstOrCreate(
                ['product_id' => $product->id, 'type' => 'opening'],
                [
                    'user_id' => $admin->id,
                    'quantity' => $product->stock_qty,
                    'reference_id' => null,
                    'note' => 'Opening stock',
                ]
            );
        });
    }
}
