<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Seed the initial demo data only once. Render containers can restart at any time.
        // This prevents a restart from resetting passwords or overwriting user changes.
        if (User::query()->exists()) {
            $this->command?->info('NaikOmzet already has users; initial seeding skipped.');
            return;
        }

        $adminPassword = env('NAIKOMZET_ADMIN_PASSWORD');
        $kasirPassword = env('NAIKOMZET_KASIR_PASSWORD');

        if (app()->environment('production') && (blank($adminPassword) || blank($kasirPassword))) {
            throw new \RuntimeException('Set NAIKOMZET_ADMIN_PASSWORD and NAIKOMZET_KASIR_PASSWORD before the first production deployment.');
        }

        $admin = User::updateOrCreate(
            ['email' => 'admin@naikomzet.com'],
            [
                'name' => 'Firman (Pemilik Toko)',
                'password' => Hash::make($adminPassword ?: 'password'),
                'role' => 'admin',
            ]
        );

        $kasir = User::updateOrCreate(
            ['email' => 'kasir@naikomzet.com'],
            [
                'name' => 'Sari (Petugas Kasir)',
                'password' => Hash::make($kasirPassword ?: 'password'),
                'role' => 'kasir',
            ]
        );

        $categories = [
            ['name' => 'Sembako Utama', 'slug' => 'sembako-utama', 'description' => 'Beras, minyak goreng, gula, dan telur'],
            ['name' => 'Bumbu Dapur', 'slug' => 'bumbu-dapur', 'description' => 'Garam, kecap, penyedap rasa, dan rempah'],
            ['name' => 'Makanan Instan', 'slug' => 'makanan-instan', 'description' => 'Mi instan, sarden, dan makanan siap saji'],
            ['name' => 'Minuman & Kopi', 'slug' => 'minuman-kopi', 'description' => 'Kopi sachet, teh, susu, dan air mineral'],
            ['name' => 'Kebersihan', 'slug' => 'kebersihan', 'description' => 'Sabun cuci, deterjen, dan perlengkapan rumah'],
        ];

        $categoryMap = [];
        foreach ($categories as $cat) {
            $model = Category::updateOrCreate(['slug' => $cat['slug']], $cat);
            $categoryMap[$cat['slug']] = $model->id;
        }

        $productsData = [
            ['category' => 'sembako-utama', 'sku' => 'SMB-001', 'name' => 'Beras Pandan Wangi 5kg', 'unit' => 'karung', 'cost_price' => 68000, 'selling_price' => 76000, 'stock' => 24, 'min_stock' => 5],
            ['category' => 'sembako-utama', 'sku' => 'SMB-002', 'name' => 'Minyak Goreng Bimoli 2L', 'unit' => 'pouch', 'cost_price' => 33000, 'selling_price' => 38000, 'stock' => 18, 'min_stock' => 6],
            ['category' => 'sembako-utama', 'sku' => 'SMB-003', 'name' => 'Gula Pasir Gulaku 1kg', 'unit' => 'kg', 'cost_price' => 15500, 'selling_price' => 18000, 'stock' => 4, 'min_stock' => 8],
            ['category' => 'sembako-utama', 'sku' => 'SMB-004', 'name' => 'Telur Ayam Negeri', 'unit' => 'kg', 'cost_price' => 26000, 'selling_price' => 29500, 'stock' => 15, 'min_stock' => 5],
            ['category' => 'sembako-utama', 'sku' => 'SMB-005', 'name' => 'Tepung Terigu Segitiga Biru 1kg', 'unit' => 'kg', 'cost_price' => 11500, 'selling_price' => 14000, 'stock' => 3, 'min_stock' => 5],
            ['category' => 'bumbu-dapur', 'sku' => 'BMB-001', 'name' => 'Kecap Manis Bango 520ml', 'unit' => 'pouch', 'cost_price' => 21000, 'selling_price' => 25000, 'stock' => 12, 'min_stock' => 4],
            ['category' => 'bumbu-dapur', 'sku' => 'BMB-002', 'name' => 'Garam Cap Kapal 250g', 'unit' => 'bks', 'cost_price' => 2500, 'selling_price' => 3500, 'stock' => 30, 'min_stock' => 10],
            ['category' => 'makanan-instan', 'sku' => 'MKN-001', 'name' => 'Indomie Goreng Original', 'unit' => 'bks', 'cost_price' => 2700, 'selling_price' => 3500, 'stock' => 60, 'min_stock' => 15],
            ['category' => 'makanan-instan', 'sku' => 'MKN-002', 'name' => 'Indomie Soto Mie', 'unit' => 'bks', 'cost_price' => 2600, 'selling_price' => 3300, 'stock' => 45, 'min_stock' => 15],
            ['category' => 'minuman-kopi', 'sku' => 'MNM-001', 'name' => 'Kopi Kapal Api Special 165g', 'unit' => 'bks', 'cost_price' => 13500, 'selling_price' => 16500, 'stock' => 14, 'min_stock' => 5],
            ['category' => 'minuman-kopi', 'sku' => 'MNM-002', 'name' => 'Teh Sariwangi Isi 25', 'unit' => 'bks', 'cost_price' => 6000, 'selling_price' => 8000, 'stock' => 20, 'min_stock' => 5],
            ['category' => 'kebersihan', 'sku' => 'KBR-001', 'name' => 'Sunlight Jeruk Nipis 650ml', 'unit' => 'pouch', 'cost_price' => 11000, 'selling_price' => 14000, 'stock' => 5, 'min_stock' => 5],
        ];

        $products = [];
        foreach ($productsData as $item) {
            $products[] = Product::updateOrCreate(
                ['sku' => $item['sku']],
                [
                    'category_id' => $categoryMap[$item['category']],
                    'name' => $item['name'],
                    'unit' => $item['unit'],
                    'cost_price' => $item['cost_price'],
                    'selling_price' => $item['selling_price'],
                    'stock' => $item['stock'],
                    'min_stock' => $item['min_stock'],
                    'is_active' => true,
                ]
            );
        }

        // Seed sample transactions over the last 7 days if none exist
        if (Transaction::count() === 0 && count($products) >= 6) {
            $sampleDays = [6, 5, 4, 3, 2, 1, 0];
            $counter = 1;

            foreach ($sampleDays as $daysAgo) {
                $date = Carbon::now()->subDays($daysAgo)->setTime(10 + ($daysAgo % 6), 15);
                $selected = [
                    ['product' => $products[0], 'qty' => 1 + ($daysAgo % 2)],
                    ['product' => $products[1], 'qty' => 2],
                    ['product' => $products[7], 'qty' => 5],
                ];

                $total = 0;
                foreach ($selected as $line) {
                    $total += $line['product']->selling_price * $line['qty'];
                }

                $paymentMethod = $daysAgo % 3 === 0 ? 'qris' : 'tunai';
                $paidAmount = $paymentMethod === 'qris' ? $total : (int) (ceil($total / 50000) * 50000);

                $tx = new Transaction([
                    'invoice_number' => 'TRX-'.$date->format('Ymd').'-'.str_pad((string) $counter++, 4, '0', STR_PAD_LEFT),
                    'user_id' => $daysAgo % 2 === 0 ? $kasir->id : $admin->id,
                    'customer_name' => $daysAgo % 2 === 0 ? 'Pelanggan Umum' : 'Ibu Rina',
                    'payment_method' => $paymentMethod,
                    'total_amount' => $total,
                    'paid_amount' => $paidAmount,
                    'change_amount' => $paidAmount - $total,
                ]);
                $tx->created_at = $date;
                $tx->updated_at = $date;
                $tx->save();

                foreach ($selected as $line) {
                    $p = $line['product'];
                    $txItem = new TransactionItem([
                        'transaction_id' => $tx->id,
                        'product_id' => $p->id,
                        'quantity' => $line['qty'],
                        'unit_price' => $p->selling_price,
                        'cost_price' => $p->cost_price,
                        'subtotal' => $p->selling_price * $line['qty'],
                    ]);
                    $txItem->created_at = $date;
                    $txItem->updated_at = $date;
                    $txItem->save();
                }
            }
        }
    }
}
