<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\TransactionItem;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function index(Request $request): Response
    {
        $startDate = $request->string('start_date', Carbon::now()->startOfMonth()->toDateString())->toString();
        $endDate = $request->string('end_date', Carbon::now()->toDateString())->toString();

        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->endOfDay();

        $transactions = Transaction::whereBetween('created_at', [$start, $end])->get();

        $totalRevenue = (int) $transactions->sum('total_amount');
        $totalTransactions = $transactions->count();

        $totalCost = (int) TransactionItem::whereHas('transaction', fn ($q) => $q->whereBetween('created_at', [$start, $end]))
            ->select(DB::raw('SUM(cost_price * quantity) as total_cost'))
            ->value('total_cost');

        $grossProfit = $totalRevenue - $totalCost;

        $paymentBreakdown = [
            'tunai' => [
                'count' => $transactions->where('payment_method', 'tunai')->count(),
                'total' => (int) $transactions->where('payment_method', 'tunai')->sum('total_amount'),
            ],
            'qris' => [
                'count' => $transactions->where('payment_method', 'qris')->count(),
                'total' => (int) $transactions->where('payment_method', 'qris')->sum('total_amount'),
            ],
        ];

        $dailyRows = Transaction::whereBetween('created_at', [$start, $end])
            ->select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('COUNT(*) as transaction_count'),
                DB::raw('SUM(total_amount) as total_revenue')
            )
            ->groupBy(DB::raw('DATE(created_at)'))
            ->orderByDesc('date')
            ->get();

        return Inertia::render('Reports/Index', [
            'filters' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
            'summary' => [
                'total_revenue' => $totalRevenue,
                'total_transactions' => $totalTransactions,
                'total_cost' => $totalCost,
                'gross_profit' => $grossProfit,
            ],
            'paymentBreakdown' => $paymentBreakdown,
            'dailyRows' => $dailyRows,
        ]);
    }
}
