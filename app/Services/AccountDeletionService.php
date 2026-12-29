<?php

namespace App\Services;

use App\Models\BusinessSetting;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Discount;
use App\Models\Expense;
use App\Models\HeldCart;
use App\Models\Income;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductVariantOption;
use App\Models\QrisSetting;
use App\Models\ReceiptSetting;
use App\Models\Receivable;
use App\Models\ReceivablePayment;
use App\Models\StockMovement;
use App\Models\SyncLog;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Hapus akun permanen + seluruh data bisnis (PRD §B / US-12).
 *
 * Aplikasi ini satu toko per instalasi (multi-outlet out of scope), tetapi master
 * data tidak punya kolom `business_id`. Karena itu:
 * - Data milik user (transaksi, item, piutang, kas, hold, sync log, token) selalu dihapus.
 * - Master data + pengaturan global (kategori, produk, diskon, pelanggan, struk, QRIS)
 *   dihapus hanya bila tidak ada bisnis lain yang tersisa di instalasi.
 * Semua dijalankan dalam satu transaksi database + pembersihan file upload.
 */
class AccountDeletionService
{
    public function delete(User $user): void
    {
        $businessId = $user->business_id;

        DB::transaction(function () use ($user, $businessId) {
            $userIds = $this->userIds($user, $businessId);

            $transactionIds = Transaction::withTrashed()
                ->whereIn('kasir_id', $userIds)
                ->pluck('id')
                ->all();

            $receivableIds = Receivable::withTrashed()
                ->whereIn('transaction_id', $transactionIds)
                ->pluck('id')
                ->all();

            // Anak dulu, induk kemudian (FK tanpa cascade: transaction_items.product_id,
            // transactions.kasir_id, expenses/incomes.created_by, held_carts.kasir_id).
            ReceivablePayment::query()->whereIn('receivable_id', $receivableIds)->delete();
            Receivable::withTrashed()->whereIn('id', $receivableIds)->forceDelete();

            TransactionItem::query()->whereIn('transaction_id', $transactionIds)->delete();
            Transaction::withTrashed()->whereIn('kasir_id', $userIds)->forceDelete();

            HeldCart::withTrashed()->whereIn('kasir_id', $userIds)->forceDelete();
            Expense::withTrashed()->whereIn('created_by', $userIds)->forceDelete();
            Income::withTrashed()->whereIn('created_by', $userIds)->forceDelete();
            SyncLog::query()->whereIn('user_id', $userIds)->delete();

            DB::table('personal_access_tokens')
                ->where('tokenable_type', User::class)
                ->whereIn('tokenable_id', $userIds)
                ->delete();

            $paths = [];

            // Master data + pengaturan hanya dihapus bila ini bisnis terakhir.
            if (! $this->hasOtherBusiness($businessId)) {
                $paths = array_merge(
                    Product::withTrashed()->whereNotNull('image_path')->pluck('image_path')->all(),
                    ReceiptSetting::query()->whereNotNull('logo_path')->pluck('logo_path')->all(),
                    QrisSetting::query()->whereNotNull('image_path')->pluck('image_path')->all(),
                );

                ProductVariantOption::withTrashed()->forceDelete();
                ProductVariant::withTrashed()->forceDelete();
                StockMovement::query()->delete();
                Product::withTrashed()->forceDelete();

                Discount::withTrashed()->forceDelete();
                Customer::withTrashed()->forceDelete();
                Category::withTrashed()->forceDelete();

                ReceiptSetting::query()->delete();
                QrisSetting::query()->delete();
            }

            // Hapus user bisnis (owner + kasir), termasuk yang sudah soft-deleted.
            User::withTrashed()->whereIn('id', $userIds)->forceDelete();

            if ($businessId) {
                BusinessSetting::where('id', $businessId)->delete();
            }

            $this->deleteFiles($paths);
        });
    }

    /**
     * @return array<int, int>
     */
    private function userIds(User $user, ?int $businessId): array
    {
        $ids = $businessId
            ? User::withTrashed()->where('business_id', $businessId)->pluck('id')->all()
            : [];

        $ids[] = $user->id;

        return array_values(array_unique(array_map('intval', $ids)));
    }

    private function hasOtherBusiness(?int $businessId): bool
    {
        if (! $businessId) {
            return BusinessSetting::query()->exists();
        }

        return BusinessSetting::query()->where('id', '!=', $businessId)->exists();
    }

    /**
     * @param  array<int, string>  $paths
     */
    private function deleteFiles(array $paths): void
    {
        if ($paths === []) {
            return;
        }

        $disk = Storage::disk('public');

        foreach (array_unique($paths) as $path) {
            if ($path && $disk->exists($path)) {
                $disk->delete($path);
            }
        }
    }
}
