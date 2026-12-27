<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MasterSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_master_data_tables_exist_with_expected_columns(): void
    {
        $tables = [
            'business_settings' => ['id', 'name', 'address', 'phone', 'email', 'tax_rate', 'logo_path', 'created_at', 'updated_at'],
            'categories' => ['id', 'uuid', 'name', 'icon', 'priority', 'is_visible', 'deleted_at'],
            'products' => ['id', 'uuid', 'category_id', 'name', 'description', 'image_path', 'price', 'cost_price', 'unit', 'manage_stock', 'stock', 'min_stock', 'is_priority', 'is_active', 'deleted_at'],
            'product_variants' => ['id', 'uuid', 'product_id', 'name', 'is_required', 'allow_multiple', 'price_mode', 'deleted_at'],
            'product_variant_options' => ['id', 'uuid', 'variant_id', 'label', 'price', 'cost_price', 'stock', 'expired_at', 'is_active', 'deleted_at'],
            'discounts' => ['id', 'uuid', 'name', 'type', 'value', 'is_active', 'deleted_at'],
            'customers' => ['id', 'uuid', 'name', 'phone', 'email', 'address', 'city', 'birth_date', 'gender', 'type', 'notes', 'is_active', 'deleted_at'],
            'receipt_settings' => ['id', 'logo_path', 'header_text', 'footer_text', 'watermark_text', 'show_tax', 'show_payment_method', 'show_notes', 'sequential_numbering', 'paper_size'],
            'qris_settings' => ['id', 'merchant_name', 'image_path', 'is_active'],
        ];

        foreach ($tables as $table => $columns) {
            $this->assertTrue(Schema::hasTable($table), "Missing table: {$table}");

            foreach ($columns as $column) {
                $this->assertTrue(Schema::hasColumn($table, $column), "Missing column: {$table}.{$column}");
            }
        }
    }

    public function test_users_has_business_id_foreign_key_column(): void
    {
        $this->assertTrue(Schema::hasColumn('users', 'business_id'));
    }
}
