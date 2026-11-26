<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSaleRequest;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Services\SaleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SaleController extends Controller
{
    public function __construct(private SaleService $saleService)
    {
    }

    public function index(Request $request)
    {
        $date = $request->query('date', now()->toDateString());
        $paymentType = $request->query('payment_type');
        $search = $request->query('search');

        $query = Sale::with(['customer', 'user', 'items'])
            ->withCount('items')
            ->whereDate('sale_date', $date)
            ->where('status', 'completed');

        if ($paymentType) {
            $query->where('payment_type', $paymentType);
        }

        if ($search) {
            $query->whereHas('customer', fn ($q) => $q->where('name', 'like', "%{$search}%"));
        }

        $sales = $query->orderByDesc('id')->paginate(20)->withQueryString();
        $totals = $this->computeTotals($date, $paymentType, $search);

        return view('sales.index', compact('sales', 'date', 'totals'));
    }

    public function create()
    {
        $customers = Customer::orderBy('name')->get();

        return view('sales.create', compact('customers'));
    }

    public function store(StoreSaleRequest $request)
    {
        try {
            $sale = $this->saleService->record($request->validated());
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('sales.receipt', $sale)
            ->with('success', 'Sale #' . $sale->id . ' recorded.');
    }

    public function show(Sale $sale)
    {
        $sale->load(['items.product', 'customer', 'user']);

        return view('sales.show', compact('sale'));
    }

    public function receipt(Sale $sale)
    {
        $sale->load(['items.product', 'customer', 'user']);

        return view('sales.receipt', compact('sale'));
    }

    public function void(Sale $sale)
    {
        try {
            $this->saleService->void($sale);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Sale #' . $sale->id . ' voided.');
    }

    /**
     * AJAX endpoint: search active products with stock > 0 by name or SKU.
     */
    public function searchProducts(Request $request)
    {
        $term = trim($request->query('q', ''));

        $products = Product::query()
            ->where('is_active', true)
            ->where('stock_qty', '>', 0)
            ->when($term !== '', function ($q) use ($term) {
                $q->where(function ($q) use ($term) {
                    $q->where('name', 'like', "%{$term}%")
                        ->orWhere('sku', 'like', "%{$term}%");
                });
            })
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'name', 'sku', 'selling_price', 'stock_qty']);

        return response()->json($products);
    }

    private function computeTotals(string $date, ?string $paymentType, ?string $search): object
    {
        $applyFilters = function ($q) use ($date, $paymentType, $search) {
            $q->whereDate('sale_date', $date)->where('status', 'completed');

            if ($paymentType) {
                $q->where('payment_type', $paymentType);
            }

            if ($search) {
                $q->whereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%"));
            }

            return $q;
        };

        return (object) [
            'total' => (float) $applyFilters(Sale::query())->sum('total_amount'),
            'paid' => (float) $applyFilters(Sale::query())->sum('amount_paid'),
            'balance' => (float) $applyFilters(Sale::query())->sum(DB::raw('total_amount - amount_paid')),
            'profit' => auth()->user()->isAdmin() ? $this->computeProfit($date, $paymentType, $search) : null,
        ];
    }

    private function computeProfit(string $date, ?string $paymentType, ?string $search): float
    {
        return (float) SaleItem::query()
            ->whereHas('sale', function ($q) use ($date, $paymentType, $search) {
                $q->whereDate('sale_date', $date)->where('status', 'completed');

                if ($paymentType) {
                    $q->where('payment_type', $paymentType);
                }

                if ($search) {
                    $q->whereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%"));
                }
            })
            ->sum(DB::raw('(unit_price - unit_cost) * quantity'));
    }
}
