<?php

namespace App\Http\Controllers;

use App\Http\Requests\RestockRequest;
use App\Http\Requests\StockAdjustmentRequest;
use App\Models\Product;
use App\Services\StockService;

class StockController extends Controller
{
    public function __construct(private StockService $stockService)
    {
    }

    public function restock(Product $product)
    {
        return view('stock.restock', compact('product'));
    }

    public function storeRestock(RestockRequest $request, Product $product)
    {
        $quantity = $request->integer('quantity');

        $this->stockService->restock($product, $quantity, $request->input('note'));

        return redirect()->route('products.index')
            ->with('success', $quantity . ' units added to "' . $product->name . '".');
    }

    public function adjust(Product $product)
    {
        return view('stock.adjust', compact('product'));
    }

    public function storeAdjust(StockAdjustmentRequest $request, Product $product)
    {
        $quantity = (int) $request->input('quantity');
        $signedQuantity = $request->input('direction') === 'add' ? $quantity : -$quantity;

        try {
            $this->stockService->adjust($product, $signedQuantity, 'adjustment', $request->input('note'));
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('products.ledger', $product)->with('success', 'Stock adjusted.');
    }
}
