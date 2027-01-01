<?php

use App\Http\Controllers\Web\Auth\ForgotPasswordController;
use App\Http\Controllers\Web\Auth\LoginController;
use App\Http\Controllers\Web\Auth\RegisterController;
use App\Http\Controllers\Web\Auth\ResetPasswordController;
use App\Http\Controllers\Web\AppearanceController;
use App\Http\Controllers\Web\BusinessSettingController;
use App\Http\Controllers\Web\CashController;
use App\Http\Controllers\Web\CashierController;
use App\Http\Controllers\Web\CategoryController;
use App\Http\Controllers\Web\CheckoutController;
use App\Http\Controllers\Web\CustomerController;
use App\Http\Controllers\Web\DeviceController;
use App\Http\Controllers\Web\DiscountController;
use App\Http\Controllers\Web\OnboardingController;
use App\Http\Controllers\Web\PosController;
use App\Http\Controllers\Web\ProductController;
use App\Http\Controllers\Web\ProductExcelController;
use App\Http\Controllers\Web\ProductVariantController;
use App\Http\Controllers\Web\QrisController;
use App\Http\Controllers\Web\ReceiptController;
use App\Http\Controllers\Web\ReceiptSettingController;
use App\Http\Controllers\Web\ReceivableController;
use App\Http\Controllers\Web\ReportController;
use App\Http\Controllers\Web\SettingsController;
use App\Http\Controllers\Web\StockController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/onboarding', [OnboardingController::class, 'index'])->name('onboarding.index');
Route::post('/onboarding/complete', [OnboardingController::class, 'complete'])->name('onboarding.complete');

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');

    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');

    Route::get('/forgot-password', [ForgotPasswordController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'store'])->name('password.email');

    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'store'])->name('password.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'active', 'device'])->group(function () {
    Route::post('/device/ping', [DeviceController::class, 'ping'])->middleware('throttle:30,1')->name('device.ping');

    Route::get('/', [PosController::class, 'index'])->name('pos.index');
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::get('/receipts/{invoice}', [ReceiptController::class, 'show'])->name('receipt.show');

    // Riwayat transaksi: owner lihat semua, kasir hanya miliknya sendiri (PRD RBAC).
    Route::get('/reports/transactions', [ReportController::class, 'transactions'])->name('reports.transactions');

    // URL lama struk: /receipt/{invoice} → /receipts/{invoice} (GET saja).
    Route::get('/receipt/{invoice}', fn (string $invoice) => redirect()->to('/receipts/'.rawurlencode($invoice), 301));

    // Master data: hanya owner (CLAUDE.md — RBAC).
    Route::middleware('role:owner')->group(function () {
        Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');

        Route::put('/settings/business', [BusinessSettingController::class, 'update'])->name('settings.business.update');
        Route::delete('/settings/account', [BusinessSettingController::class, 'destroy'])->name('settings.account.destroy');

        Route::get('/settings/receipt', [ReceiptSettingController::class, 'edit'])->name('settings.receipt');
        Route::put('/settings/receipt', [ReceiptSettingController::class, 'update'])->name('settings.receipt.update');
        Route::get('/settings/receipt/preview', [ReceiptSettingController::class, 'preview'])->name('settings.receipt.preview');

        Route::get('/settings/devices', [DeviceController::class, 'index'])->name('devices.index');
        Route::post('/settings/devices/revoke-others', [DeviceController::class, 'logoutOthers'])->name('devices.logout-others');
        Route::post('/settings/devices/{device}/revoke', [DeviceController::class, 'logout'])->name('devices.logout');
        Route::get('/settings/appearance', [AppearanceController::class, 'edit'])->name('settings.appearance');
        Route::put('/settings/appearance', [AppearanceController::class, 'update'])->name('settings.appearance.update');
        Route::get('/settings/qris', [QrisController::class, 'edit'])->name('settings.qris');
        Route::put('/settings/qris', [QrisController::class, 'update'])->name('settings.qris.update');
        Route::get('/settings/categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('/settings/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('/settings/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/settings/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
        Route::post('/settings/categories/{category}/toggle', [CategoryController::class, 'toggle'])->name('categories.toggle');

        Route::get('/settings/products', [ProductController::class, 'index'])->name('products.index');
        Route::post('/settings/products', [ProductController::class, 'store'])->name('products.store');
        Route::delete('/settings/products', [ProductController::class, 'destroyMany'])->name('products.destroy-many');
        Route::get('/settings/products/export', [ProductExcelController::class, 'export'])->name('products.export');
        Route::get('/settings/products/template', [ProductExcelController::class, 'template'])->name('products.template');
        Route::post('/settings/products/import', [ProductExcelController::class, 'import'])->name('products.import');
        Route::put('/settings/products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::delete('/settings/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

        Route::post('/settings/products/{product}/variants', [ProductVariantController::class, 'store'])->name('variants.store');
        Route::put('/settings/variants/{variant}', [ProductVariantController::class, 'update'])->name('variants.update');
        Route::delete('/settings/variants/{variant}', [ProductVariantController::class, 'destroy'])->name('variants.destroy');

        Route::get('/settings/products/{product}/stock', [StockController::class, 'index'])->name('products.stock.index');
        Route::get('/settings/products/{product}/stock/adjust', [StockController::class, 'edit'])->name('products.stock.adjust');
        Route::put('/settings/products/{product}/stock', [StockController::class, 'update'])->name('products.stock.update');
        Route::post('/settings/products/{product}/stock/restock', [StockController::class, 'restock'])->name('products.stock.restock');

        Route::get('/settings/discounts', [DiscountController::class, 'index'])->name('discounts.index');
        Route::post('/settings/discounts', [DiscountController::class, 'store'])->name('discounts.store');
        Route::put('/settings/discounts/{discount}', [DiscountController::class, 'update'])->name('discounts.update');
        Route::delete('/settings/discounts/{discount}', [DiscountController::class, 'destroy'])->name('discounts.destroy');
        Route::post('/settings/discounts/{discount}/toggle', [DiscountController::class, 'toggle'])->name('discounts.toggle');

        Route::get('/settings/cashiers', [CashierController::class, 'index'])->name('cashiers.index');
        Route::post('/settings/cashiers', [CashierController::class, 'store'])->name('cashiers.store');
        Route::put('/settings/cashiers/{cashier}', [CashierController::class, 'update'])->name('cashiers.update');
        Route::delete('/settings/cashiers/{cashier}', [CashierController::class, 'destroy'])->name('cashiers.destroy');
        Route::post('/settings/cashiers/{cashier}/toggle', [CashierController::class, 'toggle'])->name('cashiers.toggle');

        Route::get('/settings/customers', [CustomerController::class, 'index'])->name('customers.index');
        Route::post('/settings/customers', [CustomerController::class, 'store'])->name('customers.store');
        Route::put('/settings/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
        Route::delete('/settings/customers/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');
        Route::get('/settings/customers/export', [CustomerController::class, 'export'])->name('customers.export');
        Route::get('/settings/customers/template', [CustomerController::class, 'template'])->name('customers.template');
        Route::post('/settings/customers/import', [CustomerController::class, 'import'])->name('customers.import');

        // Kas: Pengeluaran & Pemasukan manual (PRD §E) — tab Kas di area Laporan.
        Route::get('/reports/cash', [CashController::class, 'index'])->name('reports.cash');
        Route::post('/reports/cash/expenses', [CashController::class, 'storeExpense'])->name('reports.cash.expenses.store');
        Route::post('/reports/cash/incomes', [CashController::class, 'storeIncome'])->name('reports.cash.incomes.store');
        Route::delete('/reports/cash/expenses/{expense}', [CashController::class, 'destroyExpense'])->name('reports.cash.expenses.destroy');
        Route::delete('/reports/cash/incomes/{income}', [CashController::class, 'destroyIncome'])->name('reports.cash.incomes.destroy');

        // Laporan (PRD §F / US-11): tab Transaksi / Kas / Laporan + export.
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        // Export: /reports/export/{format} (xlsx|csv|pdf) — sesuai API spec §10.
        Route::get('/reports/export/{format}', [ReportController::class, 'export'])
            ->whereIn('format', ['xlsx', 'csv', 'pdf'])
            ->name('reports.export');

        // URL lama (bookmark) → path baru di area Laporan; query string ikut dibawa.
        $legacyRedirect = fn (string $target) => fn (Request $request) => redirect()->to(
            $target.($request->getQueryString() ? '?'.$request->getQueryString() : ''),
            301,
        );

        // Halaman menu Pengaturan pindah ke /settings/*; bookmark lama tetap jalan.
        Route::get('/{page}/{rest?}', fn (Request $request) => $legacyRedirect('/settings/'.$request->path())($request))
            ->whereIn('page', ['products', 'categories', 'discounts', 'cashiers', 'customers', 'receivables'])
            ->where('rest', '.*');

        Route::get('/cash', $legacyRedirect('/reports/cash'));
        Route::get('/cash/transactions', $legacyRedirect('/reports/transactions'));

        // Piutang (kasbon) + pelunasan (PRD US-09 / API spec §9: POST /receivables/{uuid}/payments).
        Route::get('/settings/receivables', [ReceivableController::class, 'index'])->name('receivables.index');
        Route::post('/settings/receivables/{receivable}/payments', [ReceivableController::class, 'pay'])->name('receivables.payments.store');
    });
});
