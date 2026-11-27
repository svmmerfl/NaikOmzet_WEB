<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TransactionController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->toString();
        $date = $request->string('date')->toString();
        $paymentMethod = $request->string('payment_method')->toString();

        $transactions = Transaction::with(['user:id,name', 'items.product:id,name'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('invoice_number', 'like', "%{$search}%")
                        ->orWhere('customer_name', 'like', "%{$search}%")
                        ->orWhereHas('items.product', fn ($p) => $p->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($date !== '', fn ($q) => $q->whereDate('created_at', $date))
            ->when($paymentMethod !== '', fn ($q) => $q->where('payment_method', $paymentMethod))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Transactions/Index', [
            'transactions' => $transactions,
            'filters' => [
                'search' => $search,
                'date' => $date,
                'payment_method' => $paymentMethod,
            ],
        ]);
    }

    public function show(Transaction $transaction): Response
    {
        $transaction->load(['user:id,name', 'items.product:id,name,unit,sku']);

        return Inertia::render('Transactions/Show', [
            'transaction' => $transaction,
        ]);
    }
}
