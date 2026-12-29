<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Expense;
use App\Models\Income;
use App\Models\Product;
use App\Models\Receivable;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->owner = User::factory()->owner()->create();
        $this->category = Category::create(['name' => 'Skincare']);
    }

    private function makeTransaction(array $overrides = [], array $items = []): Transaction
    {
        static $counter = 0;
        $counter++;

        $transaction = Transaction::create(array_merge([
            'uuid' => 'trx-uuid-'.$counter,
            'invoice_no' => 'INV-TEST-'.$counter,
            'device_id' => 'dev-1',
            'kasir_id' => $this->owner->id,
            'subtotal' => 100000,
            'total' => 100000,
            'payment_method' => 'tunai',
            'paid_amount' => 100000,
            'status' => 'lunas',
        ], $overrides));

        foreach ($items as $item) {
            TransactionItem::create(array_merge([
                'transaction_id' => $transaction->id,
                'product_id' => $item['product_id'] ?? Product::create([
                    'category_id' => $this->category->id,
                    'name' => 'Produk '.$counter,
                    'price' => 10000,
                    'cost_price' => 6000,
                    'unit' => 'pcs',
                    'manage_stock' => false,
                    'stock' => 0,
                    'min_stock' => 0,
                ])->id,
                'product_name' => 'Produk',
                'price' => 100000,
                'cost_price' => 60000,
                'qty' => 1,
                'discount_amount' => 0,
                'subtotal' => 100000,
            ], $item));
        }

        return $transaction;
    }

    public function test_kasir_cannot_access_reports(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->get('/reports')
            ->assertForbidden();

        $this->actingAs(User::factory()->kasir()->create())
            ->get('/reports/export/xlsx')
            ->assertForbidden();

        $this->actingAs(User::factory()->kasir()->create())
            ->get('/cash/transactions')
            ->assertForbidden();
    }

    public function test_summary_computes_gross_and_net_profit(): void
    {
        $product = Product::create([
            'category_id' => $this->category->id,
            'name' => 'Serum',
            'price' => 100000,
            'cost_price' => 60000,
            'unit' => 'pcs',
            'manage_stock' => false,
            'stock' => 0,
            'min_stock' => 0,
        ]);

        $this->makeTransaction(['total' => 200000, 'subtotal' => 200000], [[
            'product_id' => $product->id,
            'product_name' => 'Serum',
            'price' => 100000,
            'cost_price' => 60000,
            'qty' => 2,
            'subtotal' => 200000,
        ]]);

        Expense::create([
            'date' => now()->format('Y-m-d'),
            'amount' => 25000,
            'category' => 'Listrik',
            'description' => 'Token',
            'created_by' => $this->owner->id,
        ]);

        Income::create([
            'date' => now()->format('Y-m-d'),
            'amount' => 500000,
            'category' => 'Modal',
            'description' => 'Suntik modal',
            'created_by' => $this->owner->id,
        ]);

        $summary = app(ReportService::class)->summary(Carbon::today(), Carbon::today());

        $this->assertSame(200000.0, (float) $summary['sales']);
        $this->assertSame(1, $summary['transactions']);
        $this->assertSame(120000.0, (float) $summary['cost_sold']);
        // Laba Kotor = 200.000 − 120.000
        $this->assertSame(80000.0, (float) $summary['gross_profit']);
        $this->assertSame(25000.0, (float) $summary['expense']);
        $this->assertSame(500000.0, (float) $summary['income']);
        // Laba Bersih = 80.000 − 25.000
        $this->assertSame(55000.0, (float) $summary['net_profit']);
        $this->assertSame(200000.0, (float) $summary['average_per_trx']);
    }

    public function test_summary_counts_unpaid_receivables(): void
    {
        $transaction = $this->makeTransaction([
            'total' => 150000,
            'subtotal' => 150000,
            'payment_method' => 'kasbon',
            'paid_amount' => 0,
            'status' => 'kasbon',
        ]);

        Receivable::create([
            'transaction_id' => $transaction->id,
            'customer_name' => 'Budi',
            'total_amount' => 150000,
            'paid_amount' => 50000,
            'remaining' => 100000,
            'status' => Receivable::STATUS_BELUM_LUNAS,
        ]);

        $summary = app(ReportService::class)->summary(Carbon::today(), Carbon::today());

        $this->assertSame(100000.0, (float) $summary['receivable_unpaid']);
        $this->assertSame(1, $summary['receivable_unpaid_count']);
    }

    public function test_report_dashboard_renders_stat_cards_and_products_without_cost(): void
    {
        Product::create([
            'category_id' => $this->category->id,
            'name' => 'Tanpa HPP',
            'price' => 50000,
            'cost_price' => null,
            'unit' => 'pcs',
            'manage_stock' => true,
            'stock' => 2,
            'min_stock' => 5,
        ]);

        $this->actingAs($this->owner)
            ->get('/reports')
            ->assertOk()
            ->assertSee('Penjualan')
            ->assertSee('Transaksi')
            ->assertSee('Kasbon')
            ->assertSee('Rata-rata/Trx')
            ->assertSee('Modal Terjual')
            ->assertSee('Laba Kotor')
            ->assertSee('Pengeluaran')
            ->assertSee('Pemasukan Kas')
            ->assertSee('Laba Bersih')
            ->assertSee('Grafik Penjualan')
            ->assertSee('Produk Terlaris')
            ->assertSee('Produk Paling Tidak Laku')
            ->assertSee('Produk Tanpa Modal')
            ->assertSee('Stok Menipis')
            ->assertSee('Metode Pembayaran')
            ->assertSee('Tanpa HPP')
            ->assertSee('2 tersisa');
    }

    public function test_report_respects_period_filter(): void
    {
        $old = $this->makeTransaction(['total' => 999000, 'subtotal' => 999000]);
        $old->forceFill(['created_at' => now()->subDays(10)])->save();

        $this->actingAs($this->owner)
            ->get('/reports?period=today')
            ->assertOk()
            ->assertDontSee('Rp999.000');

        $this->actingAs($this->owner)
            ->get('/reports?period=custom&from='.now()->subDays(11)->format('Y-m-d').'&to='.now()->format('Y-m-d'))
            ->assertOk()
            ->assertSee('Rp999.000');
    }

    public function test_transactions_tab_lists_and_filters_transactions(): void
    {
        $tunai = $this->makeTransaction(['invoice_no' => 'INV-TUNAI-1', 'payment_method' => 'tunai', 'total' => 75000]);
        $qris = $this->makeTransaction(['invoice_no' => 'INV-QRIS-1', 'payment_method' => 'qris', 'total' => 125000]);

        $this->actingAs($this->owner)
            ->get('/reports/transactions')
            ->assertOk()
            ->assertSee('INV-TUNAI-1')
            ->assertSee('INV-QRIS-1')
            ->assertSee('Semua Status')
            ->assertSee('Semua Pembayaran');

        $this->actingAs($this->owner)
            ->get('/reports/transactions?payment=qris')
            ->assertOk()
            ->assertSee('INV-QRIS-1')
            ->assertDontSee('INV-TUNAI-1');
    }

    public function test_transactions_tab_searches_and_summarizes_across_pages(): void
    {
        foreach (range(1, 31) as $i) {
            $this->makeTransaction(['invoice_no' => 'INV-PAGE-'.$i, 'total' => 1000]);
        }

        // Ringkasan menghitung seluruh hasil filter, bukan hanya 30 baris di halaman pertama.
        $this->actingAs($this->owner)
            ->get('/reports/transactions')
            ->assertOk()
            ->assertSee('Rp31.000')
            ->assertSee('Halaman daftar transaksi');

        $this->actingAs($this->owner)
            ->get('/reports/transactions?q=page-31')
            ->assertOk()
            ->assertSee('INV-PAGE-31')
            ->assertDontSee('INV-PAGE-30');
    }

    public function test_transaction_export_follows_screen_filters(): void
    {
        $this->makeTransaction(['invoice_no' => 'INV-TUNAI-9', 'payment_method' => 'tunai']);
        $this->makeTransaction(['invoice_no' => 'INV-QRIS-9', 'payment_method' => 'qris']);

        $csv = $this->actingAs($this->owner)
            ->get('/reports/export/csv?scope=transactions&payment=qris')
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('INV-QRIS-9', $csv);
        $this->assertStringNotContainsString('INV-TUNAI-9', $csv);

        $this->actingAs($this->owner)
            ->get('/reports/export/pdf?scope=transactions&q=tunai')
            ->assertOk()
            ->assertSee('INV-TUNAI-9')
            ->assertDontSee('INV-QRIS-9');

        $this->actingAs($this->owner)->get('/reports/export/xlsx?scope=transactions')->assertOk()->assertDownload();
    }

    public function test_least_selling_products_include_unsold_ones(): void
    {
        Product::create([
            'category_id' => $this->category->id, 'name' => 'Belum Laku', 'price' => 1000,
            'unit' => 'pcs', 'manage_stock' => false, 'stock' => 0, 'min_stock' => 0,
        ]);
        $this->makeTransaction([], [['product_name' => 'Laku']]);

        $ranking = app(ReportService::class)->productRanking(Carbon::today(), Carbon::today());

        $this->assertSame('Belum Laku', $ranking['least'][0]['name']);
        $this->assertSame(0, $ranking['least'][0]['qty']);
        $this->assertSame(1, $ranking['unsold']);
    }

    public function test_sales_chart_defaults_to_seven_days_and_accepts_other_ranges(): void
    {
        $this->actingAs($this->owner)
            ->get('/reports')
            ->assertOk()
            ->assertViewHas('chartDays', 7)
            ->assertViewHas('salesByDay', fn (array $days) => count($days) === 7);

        foreach ([14 => 14, 30 => 30, 999 => 7] as $requested => $expected) {
            $this->actingAs($this->owner)
                ->get('/reports?chart='.$requested)
                ->assertViewHas('salesByDay', fn (array $days) => count($days) === $expected);
        }
    }

    public function test_transactions_tab_shows_empty_state(): void
    {
        $this->actingAs($this->owner)
            ->get('/reports/transactions')
            ->assertOk()
            ->assertSee('Tidak ada transaksi')
            ->assertSee('Belum ada transaksi pada periode yang dipilih');
    }

    public function test_transactions_tab_is_owner_only(): void
    {
        $kasir = User::factory()->kasir()->create();

        // RBAC: kasir tidak boleh melihat laporan penjualan owner (PRD §3).
        $this->actingAs($kasir)->get('/reports')->assertForbidden();
        $this->actingAs($kasir)->get('/reports/cash')->assertForbidden();
        $this->actingAs($kasir)->get('/reports/export/xlsx')->assertForbidden();
    }

    public function test_kasir_sees_only_own_transaction_history(): void
    {
        $kasir = User::factory()->kasir()->create();
        $this->makeTransaction(['invoice_no' => 'INV-OWN-1', 'kasir_id' => $kasir->id, 'total' => 55000]);
        $this->makeTransaction(['invoice_no' => 'INV-OTHER-1', 'kasir_id' => $this->owner->id, 'total' => 88000]);

        // Kasir boleh membuka riwayatnya sendiri (PRD RBAC: riwayat miliknya).
        $this->actingAs($kasir)
            ->get('/reports/transactions')
            ->assertOk()
            ->assertSee('Riwayat Transaksi')
            ->assertSee('INV-OWN-1')
            ->assertDontSee('INV-OTHER-1')
            // Kontrol milik owner tidak ikut tampil.
            ->assertDontSee('data-report-export-open', false)
            ->assertDontSee(route('reports.cash'), false);
    }

    public function test_owner_sees_all_transactions_and_export_controls(): void
    {
        $kasir = User::factory()->kasir()->create();
        $this->makeTransaction(['invoice_no' => 'INV-OWN-2', 'kasir_id' => $kasir->id, 'total' => 55000]);
        $this->makeTransaction(['invoice_no' => 'INV-OTHER-2', 'kasir_id' => $this->owner->id, 'total' => 88000]);

        $this->actingAs($this->owner)
            ->get('/reports/transactions')
            ->assertOk()
            ->assertSee('INV-OWN-2')
            ->assertSee('INV-OTHER-2')
            ->assertSee('data-report-export-open', false);
    }

    public function test_kasir_history_ignores_deleted_status_filter(): void
    {
        $kasir = User::factory()->kasir()->create();
        $trx = $this->makeTransaction(['invoice_no' => 'INV-DEL-1', 'kasir_id' => $kasir->id]);
        $trx->delete();

        // Kasir tidak boleh melihat transaksi terhapus walau memanipulasi query status.
        $this->actingAs($kasir)
            ->get('/reports/transactions?status=deleted')
            ->assertOk()
            ->assertDontSee('INV-DEL-1')
            ->assertSee('Tidak ada transaksi');
    }

    public function test_kasir_bottom_nav_links_to_transaction_history(): void
    {
        $kasir = User::factory()->kasir()->create();

        $this->actingAs($kasir)
            ->get('/')
            ->assertOk()
            ->assertSee(route('reports.transactions'), false);
    }

    public function test_payment_breakdown_groups_by_method(): void
    {
        $this->makeTransaction(['payment_method' => 'tunai', 'total' => 40000]);
        $this->makeTransaction(['payment_method' => 'tunai', 'total' => 60000]);
        $this->makeTransaction(['payment_method' => 'qris', 'total' => 50000]);

        $rows = collect(app(ReportService::class)->paymentBreakdown(Carbon::today(), Carbon::today()))
            ->keyBy('method');

        $this->assertSame(2, $rows['tunai']['count']);
        $this->assertSame(100000.0, (float) $rows['tunai']['total']);
        $this->assertSame(1, $rows['qris']['count']);
        $this->assertSame(50000.0, (float) $rows['qris']['total']);
    }

    public function test_product_ranking_orders_by_qty(): void
    {
        $this->makeTransaction([], [
            ['product_name' => 'Laris', 'qty' => 5, 'price' => 10000, 'cost_price' => 5000, 'subtotal' => 50000],
            ['product_name' => 'Kurang', 'qty' => 1, 'price' => 10000, 'cost_price' => 5000, 'subtotal' => 10000],
        ]);

        $ranking = app(ReportService::class)->productRanking(Carbon::today(), Carbon::today());

        $this->assertSame('Laris', $ranking['top'][0]['name']);
        $this->assertSame(5, $ranking['top'][0]['qty']);
        $this->assertSame('Kurang', $ranking['least'][0]['name']);
    }

    public function test_sales_by_day_fills_dates_without_sales(): void
    {
        $this->makeTransaction(['total' => 30000]);

        $days = app(ReportService::class)->salesByDay(Carbon::today()->subDays(2), Carbon::today());

        $this->assertCount(3, $days);
        $this->assertSame(30000.0, (float) end($days)['total']);
        $this->assertSame(0.0, (float) $days[0]['total']);
    }

    public function test_export_xlsx_downloads_spreadsheet(): void
    {
        $this->makeTransaction(['total' => 88000]);

        $response = $this->actingAs($this->owner)->get('/reports/export/xlsx?period=today');

        $response->assertOk();
        $this->assertStringContainsString('spreadsheetml', $response->headers->get('content-type'));
        $this->assertStringContainsString('attachment', $response->headers->get('content-disposition'));
    }

    public function test_export_csv_streams_report(): void
    {
        $this->makeTransaction(['total' => 88000]);

        $response = $this->actingAs($this->owner)->get('/reports/export/csv?period=today');

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('content-type'));

        $content = $response->streamedContent();

        $this->assertStringContainsString('Penjualan', $content);
        $this->assertStringContainsString('Laba Bersih', $content);
    }

    public function test_export_pdf_renders_printable_page(): void
    {
        $this->makeTransaction(['total' => 88000]);

        $this->actingAs($this->owner)
            ->get('/reports/export/pdf?period=today')
            ->assertOk()
            ->assertSee('Laporan Penjualan')
            ->assertSee('Simpan sebagai PDF')
            ->assertSee('Cetak / Simpan sebagai PDF')
            ->assertSee('Laba Bersih');
    }

    public function test_report_filter_sheet_and_export_sheet_render(): void
    {
        $this->actingAs($this->owner)
            ->get('/reports')
            ->assertOk()
            ->assertSee('Filter Laporan')
            ->assertSee('Periode Waktu')
            ->assertSee('Export Laporan')
            ->assertSee('Excel (XLSX)')
            ->assertSee('CSV')
            ->assertSee('PDF');
    }

    public function test_report_headers_hide_sync_badge_and_profile(): void
    {
        foreach (['/reports', '/reports/cash', '/reports/transactions'] as $url) {
            $this->actingAs($this->owner)
                ->get($url)
                ->assertOk()
                ->assertDontSee('data-sync-status', false)
                ->assertDontSee('data-account-menu', false);
        }

        $this->actingAs($this->owner)->get('/reports')->assertSee('Export');
        $this->actingAs($this->owner)->get('/reports/cash')->assertSee('Tambah');
    }
}
