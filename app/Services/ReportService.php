<?php

namespace App\Services;

use App\Models\Debt;
use App\Models\DebtPayment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Support\Facades\DB;

class ReportService
{
    // ------------------------------------------------------------------
    // Dashboard
    // ------------------------------------------------------------------

    /**
     * Everything the dashboard needs in one array.
     */
    public function dashboard(): array
    {
        $today = now()->toDateString();

        return [
            'today_sales' => $this->salesTotal($today),
            'today_transactions' => $this->transactionsCount($today),
            'today_profit' => $this->profit($today),
            'outstanding_debts' => $this->outstandingDebts(),
            'low_stock_count' => $this->lowStockCount(),
            'low_stock_products' => $this->lowStockProducts(8),
            'chart' => $this->salesByDay(7),
            'top_products' => $this->topProducts(7, 5),
            'recent_sales' => $this->recentSales(5),
        ];
    }

    public function salesTotal(string $date): float
    {
        return (float) Sale::whereDate('sale_date', $date)
            ->where('status', 'completed')
            ->sum('total_amount');
    }

    public function transactionsCount(string $date): int
    {
        return Sale::whereDate('sale_date', $date)
            ->where('status', 'completed')
            ->count();
    }

    public function profit(string $date): float
    {
        return (float) SaleItem::query()
            ->whereHas('sale', fn ($q) => $q->whereDate('sale_date', $date)->where('status', 'completed'))
            ->sum(DB::raw('(unit_price - unit_cost) * quantity'));
    }

    public function outstandingDebts(): float
    {
        return (float) Debt::where('status', 'open')->sum('balance');
    }

    public function lowStockCount(): int
    {
        return Product::where('is_active', true)->lowStock()->count();
    }

    public function lowStockProducts(int $limit = 8)
    {
        return Product::where('is_active', true)
            ->lowStock()
            ->orderBy('stock_qty')
            ->limit($limit)
            ->get();
    }

    /**
     * Daily sales totals for the last N days, shaped for Chart.js.
     */
    public function salesByDay(int $days = 7): array
    {
        $labels = [];
        $values = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $labels[] = $date->format('M j');
            $values[] = $this->salesTotal($date->toDateString());
        }

        return ['labels' => $labels, 'values' => $values];
    }

    /**
     * Top-selling products by quantity over the last N days.
     */
    public function topProducts(int $days = 7, int $limit = 5)
    {
        $since = now()->subDays($days - 1)->startOfDay()->toDateString();

        return SaleItem::query()
            ->select('product_id', DB::raw('SUM(quantity) as total_qty'))
            ->whereHas('sale', fn ($q) => $q->where('status', 'completed')->whereDate('sale_date', '>=', $since))
            ->with('product:id,name')
            ->groupBy('product_id')
            ->orderByDesc('total_qty')
            ->limit($limit)
            ->get();
    }

    public function recentSales(int $limit = 5)
    {
        return Sale::with(['customer', 'user'])
            ->where('status', 'completed')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    // ------------------------------------------------------------------
    // Evening closing
    // ------------------------------------------------------------------

    /**
     * All the figures shown on the closing screen for one date.
     */
    public function closingSummary(string $date): array
    {
        $totalSales = (float) Sale::whereDate('sale_date', $date)->where('status', 'completed')->sum('total_amount');
        $cashSales = (float) Sale::whereDate('sale_date', $date)->where('status', 'completed')->where('payment_type', 'cash')->sum('total_amount');
        $mpesaSales = (float) Sale::whereDate('sale_date', $date)->where('status', 'completed')->where('payment_type', 'mpesa')->sum('total_amount');
        $creditSales = (float) Sale::whereDate('sale_date', $date)->where('status', 'completed')->where('payment_type', 'credit')->sum('total_amount');
        $transactions = Sale::whereDate('sale_date', $date)->where('status', 'completed')->count();
        $profit = (float) SaleItem::query()
            ->whereHas('sale', fn ($q) => $q->whereDate('sale_date', $date)->where('status', 'completed'))
            ->sum(DB::raw('(unit_price - unit_cost) * quantity'));

        $debtCash = (float) DebtPayment::whereDate('paid_on', $date)->where('payment_method', 'cash')->sum('amount');
        $debtMpesa = (float) DebtPayment::whereDate('paid_on', $date)->where('payment_method', 'mpesa')->sum('amount');

        // Physical cash that should be in the till:
        // cash received on sales + cash received on debt payments.
        $cashPaidOnSales = (float) Sale::whereDate('sale_date', $date)->where('status', 'completed')->where('payment_type', 'cash')->sum('amount_paid');
        $expectedCash = round($cashPaidOnSales + $debtCash, 2);

        return [
            'total_sales' => $totalSales,
            'cash_sales' => $cashSales,
            'mpesa_sales' => $mpesaSales,
            'credit_sales' => $creditSales,
            'transactions' => $transactions,
            'profit' => $profit,
            'debt_cash' => $debtCash,
            'debt_mpesa' => $debtMpesa,
            'expected_cash' => $expectedCash,
        ];
    }
}
