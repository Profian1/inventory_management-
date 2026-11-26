<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Services\StockService;
use Illuminate\Http\Request;
use Picqer\Barcode\BarcodeGeneratorSVG;

class ProductController extends Controller
{
    public function __construct(private StockService $stockService)
    {
    }

    public function index(Request $request)
    {
        $query = Product::with('category');

        // Search by product name or SKU.
        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        // Filter by category.
        if ($categoryId = $request->query('category')) {
            $query->where('category_id', $categoryId);
        }

        // Show only low-stock products.
        if ($request->boolean('low_stock')) {
            $query->lowStock();
        }

        $products = $query->orderBy('name')->paginate(15)->withQueryString();
        $categories = Category::orderBy('name')->get();

        return view('products.index', compact('products', 'categories'));
    }

    public function create()
    {
        $categories = Category::orderBy('name')->get();

        return view('products.create', compact('categories'));
    }

    public function store(StoreProductRequest $request)
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        // Opening stock is applied through StockService so a movement is recorded.
        $openingStock = (int) $data['stock_qty'];
        $data['stock_qty'] = 0;

        $product = Product::create($data);

        if ($openingStock > 0) {
            $this->stockService->adjust($product, $openingStock, 'opening', 'Opening stock');
        }

        return redirect()->route('products.index')->with('success', 'Product "' . $product->name . '" created.');
    }

    public function edit(Product $product)
    {
        $categories = Category::orderBy('name')->get();

        return view('products.edit', compact('product', 'categories'));
    }

    public function update(UpdateProductRequest $request, Product $product)
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        $product->update($data);

        return redirect()->route('products.index')->with('success', 'Product "' . $product->name . '" updated.');
    }

    public function destroy(Product $product)
    {
        // Soft approach: products with sales history are deactivated, not deleted.
        if ($product->saleItems()->exists()) {
            $product->update(['is_active' => false]);

            return redirect()->route('products.index')
                ->with('warning', '"' . $product->name . '" has sales history, so it was deactivated instead of deleted.');
        }

        // No sales: remove its stock movements first (foreign key), then delete.
        $product->stockMovements()->delete();
        $product->delete();

        return redirect()->route('products.index')->with('success', 'Product deleted.');
    }

    public function ledger(Product $product)
    {
        $movements = $this->stockService->ledger($product);

        return view('products.ledger', compact('product', 'movements'));
    }

    public function barcode(Product $product)
    {
        $barcode = null;

        // Only render a barcode when the product actually has a SKU.
        if ($product->sku) {
            $barcode = (new BarcodeGeneratorSVG())->getBarcode($product->sku, BarcodeGeneratorSVG::TYPE_CODE_128);
        }

        return view('products.barcode', compact('product', 'barcode'));
    }
}
