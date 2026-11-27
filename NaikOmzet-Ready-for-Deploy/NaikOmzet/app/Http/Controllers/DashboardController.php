<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $period = $request->string('period', 'weekly')->toString();
        $today = Carbon::today();

        $todayRevenue = (int) Transaction::whereDate('created_at', $today)->sum('total_amount');
        $todayTransactions = Transaction::whereDate('created_at', $today)->count();
        $avgTransaction = $todayTransactions > 0 ? (int) round($todayRevenue / $todayTransactions) : 0;
        $totalProducts = Product::where('is_active', true)->count();

        $lowStockProducts = Product::with('category')
            ->where('is_active', true)
            ->whereColumn('stock', '<=', 'min_stock')
            ->orderBy('stock')
            ->get();

        $chart = $this->buildChartData($period);

        $topProducts = TransactionItem::select(
            'product_id',
            DB::raw('SUM(quantity) as total_qty'),
            DB::raw('SUM(subtotal) as total_revenue')
        )
            ->with('product:id,name,unit')
            ->groupBy('product_id')
            ->orderByDesc('total_qty')
            ->limit(5)
            ->get()
            ->map(fn ($item) => [
                'name' => $item->product?->name ?? 'Produk Dihapus',
                'unit' => $item->product?->unit ?? 'pcs',
                'total_qty' => (int) $item->total_qty,
                'total_revenue' => (int) $item->total_revenue,
            ]);

        $recentTransactions = Transaction::with('user:id,name')
            ->latest()
            ->limit(5)
            ->get();

        return Inertia::render('Dashboard', [
            'kpis' => [
                'today_revenue' => $todayRevenue,
                'today_transactions' => $todayTransactions,
                'avg_transaction' => $avgTransaction,
                'total_products' => $totalProducts,
                'low_stock_count' => $lowStockProducts->count(),
            ],
            'period' => $period,
            'chart' => $chart,
            'lowStockProducts' => $lowStockProducts,
            'topProducts' => $topProducts,
            'recentTransactions' => $recentTransactions,
        ]);
    }

    private function buildChartData(string $period): array
    {
        $labels = [];
        $revenues = [];
        $counts = [];
        $isCurrent = [];

        if ($period === 'monthly') {
            $now = Carbon::now();
            $monthsToShow = min(11, $now->month);
            for ($m = 1; $m <= $monthsToShow; $m++) {
                $start = Carbon::create($now->year, $m, 1)->startOfMonth();
                $end = $start->copy()->endOfMonth();
                $labels[] = $start->translatedFormat('M Y');
                $revenues[] = (int) Transaction::whereBetween('created_at', [$start, $end])->sum('total_amount');
                $counts[] = Transaction::whereBetween('created_at', [$start, $end])->count();
                $isCurrent[] = $m === $now->month;
            }
        } elseif ($period === 'yearly') {
            $currentYear = Carbon::now()->year;
            for ($y = $currentYear - 4; $y <= $currentYear; $y++) {
                $start = Carbon::create($y, 1, 1)->startOfYear();
                $end = $start->copy()->endOfYear();
                $labels[] = (string) $y;
                $revenues[] = (int) Transaction::whereBetween('created_at', [$start, $end])->sum('total_amount');
                $counts[] = Transaction::whereBetween('created_at', [$start, $end])->count();
                $isCurrent[] = $y === $currentYear;
            }
        } else {
            // Default: 7 days / weekly view (12 weeks or 7 days; let's provide 7 days for clear daily trend)
            for ($i = 6; $i >= 0; $i--) {
                $day = Carbon::today()->subDays($i);
                $labels[] = $day->format('d M');
                $revenues[] = (int) Transaction::whereDate('created_at', $day)->sum('total_amount');
                $counts[] = Transaction::whereDate('created_at', $day)->count();
                $isCurrent[] = $i === 0;
            }
        }

        $totalRevenue = array_sum($revenues);
        $totalCount = array_sum($counts);
        $avgRevenue = count($revenues) > 0 ? (int) round($totalRevenue / count($revenues)) : 0;

        return [
            'labels' => $labels,
            'revenues' => $revenues,
            'counts' => $counts,
            'isCurrent' => $isCurrent,
            'summary' => [
                'total_revenue' => $totalRevenue,
                'avg_revenue' => $avgRevenue,
                'total_transactions' => $totalCount,
            ],
        ];
    }
}
