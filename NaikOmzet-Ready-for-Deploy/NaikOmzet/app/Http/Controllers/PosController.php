<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PosController extends Controller
{
    public function index(): Response
    {
        $products = Product::with('category:id,name,slug')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $categories = Category::orderBy('name')->get(['id', 'name', 'slug']);

        return Inertia::render('Pos/Index', [
            'products' => $products,
            'categories' => $categories,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_name' => ['nullable', 'string', 'max:100'],
            'payment_method' => ['required', 'in:tunai,qris'],
            'paid_amount' => ['required', 'integer', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ], [
            'items.required' => 'Keranjang belanja tidak boleh kosong.',
            'items.min' => 'Minimal harus ada 1 barang dalam transaksi.',
            'payment_method.in' => 'Metode pembayaran harus tunai atau qris.',
        ]);

        $transaction = DB::transaction(function () use ($validated, $request) {
            $totalAmount = 0;
            $preparedItems = [];

            foreach ($validated['items'] as $line) {
                /** @var Product $product */
                $product = Product::where('id', $line['product_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! $product->is_active) {
                    throw ValidationException::withMessages([
                        'items' => "Produk {$product->name} sudah tidak aktif.",
                    ]);
                }

                $qty = (int) $line['quantity'];
                if ($product->stock < $qty) {
                    throw ValidationException::withMessages([
                        'items' => "Stok {$product->name} tidak mencukupi (tersedia: {$product->stock} {$product->unit}).",
                    ]);
                }

                $subtotal = $product->selling_price * $qty;
                $totalAmount += $subtotal;

                $preparedItems[] = [
                    'product' => $product,
                    'quantity' => $qty,
                    'unit_price' => $product->selling_price,
                    'cost_price' => $product->cost_price,
                    'subtotal' => $subtotal,
                ];
            }

            $paidAmount = $validated['payment_method'] === 'qris'
                ? $totalAmount
                : (int) $validated['paid_amount'];

            if ($paidAmount < $totalAmount) {
                throw ValidationException::withMessages([
                    'paid_amount' => 'Nominal pembayaran kurang dari total belanja.',
                ]);
            }

            $todayPrefix = 'TRX-'.now()->format('Ymd').'-';
            $lastToday = Transaction::where('invoice_number', 'like', $todayPrefix.'%')
                ->orderByDesc('id')
                ->first();
            $nextSeq = $lastToday
                ? ((int) substr($lastToday->invoice_number, -4)) + 1
                : 1;

            $transaction = Transaction::create([
                'invoice_number' => $todayPrefix.str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT),
                'user_id' => $request->user()->id,
                'customer_name' => ($validated['customer_name'] ?? null) ?: 'Pelanggan Umum',
                'payment_method' => $validated['payment_method'],
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'change_amount' => $paidAmount - $totalAmount,
            ]);

            foreach ($preparedItems as $item) {
                TransactionItem::create([
                    'transaction_id' => $transaction->id,
                    'product_id' => $item['product']->id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'cost_price' => $item['cost_price'],
                    'subtotal' => $item['subtotal'],
                ]);

                $item['product']->decrement('stock', $item['quantity']);
            }

            return $transaction->load(['items.product:id,name,unit,sku', 'user:id,name']);
        });

        return redirect()->route('pos.index')
            ->with('success', "Transaksi {$transaction->invoice_number} berhasil disimpan.")
            ->with('receipt', $transaction);
    }
}
