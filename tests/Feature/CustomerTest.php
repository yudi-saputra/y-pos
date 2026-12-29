<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class CustomerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_kasir_cannot_access_customers(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->get('/settings/customers')
            ->assertForbidden();
    }

    public function test_owner_can_see_customers_with_stats(): void
    {
        Customer::create(['name' => 'Budi', 'phone' => '0812', 'type' => 'vip', 'is_active' => true]);
        Customer::create(['name' => 'Siti', 'phone' => '0813', 'type' => 'reguler', 'is_active' => false]);

        $this->actingAs(User::factory()->owner()->create())
            ->get('/settings/customers')
            ->assertOk()
            ->assertSee('Kelola Pelanggan')
            ->assertSee('Budi')
            ->assertSee('Siti')
            ->assertSee('VIP')
            ->assertSee('Total Pelanggan');
    }

    public function test_owner_can_create_customer(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post('/settings/customers', [
                'name' => 'Budi Santoso',
                'phone' => '08123456789',
                'email' => 'budi@example.com',
                'address' => 'Jl. Merdeka 1',
                'city' => 'Bandung',
                'birth_date' => '1995-08-17',
                'gender' => 'pria',
                'type' => 'vip',
                'notes' => 'Suka skincare',
                'is_active' => 1,
            ])
            ->assertRedirect(route('customers.index'));

        $customer = Customer::firstOrFail();

        $this->assertSame('Budi Santoso', $customer->name);
        $this->assertNotNull($customer->uuid);
        $this->assertSame('vip', $customer->type);
        $this->assertSame('1995-08-17', $customer->birth_date->format('Y-m-d'));
        $this->assertTrue($customer->is_active);
    }

    public function test_name_phone_and_type_are_required(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post('/settings/customers', [])
            ->assertSessionHasErrors(['name', 'phone', 'type']);
    }

    public function test_type_must_be_known(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post('/settings/customers', ['name' => 'A', 'phone' => '0812', 'type' => 'bogus'])
            ->assertSessionHasErrors('type');
    }

    public function test_birth_date_must_be_in_the_past(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post('/settings/customers', [
                'name' => 'A', 'phone' => '0812', 'type' => 'reguler',
                'birth_date' => now()->addDay()->format('Y-m-d'),
            ])
            ->assertSessionHasErrors('birth_date');
    }

    public function test_owner_can_update_customer(): void
    {
        $customer = Customer::create(['name' => 'Budi', 'phone' => '0812', 'type' => 'reguler']);

        $this->actingAs(User::factory()->owner()->create())
            ->put("/settings/customers/{$customer->id}", [
                'name' => 'Budi Baru',
                'phone' => '08999',
                'type' => 'grosir',
                'is_active' => 0,
            ])
            ->assertRedirect(route('customers.index'));

        $customer->refresh();

        $this->assertSame('Budi Baru', $customer->name);
        $this->assertSame('grosir', $customer->type);
        $this->assertFalse($customer->is_active);
    }

    public function test_owner_can_delete_customer(): void
    {
        $customer = Customer::create(['name' => 'Budi', 'phone' => '0812', 'type' => 'reguler']);

        $this->actingAs(User::factory()->owner()->create())
            ->delete("/settings/customers/{$customer->id}")
            ->assertRedirect(route('customers.index'));

        $this->assertSoftDeleted('customers', ['id' => $customer->id]);
    }

    public function test_customers_can_be_searched_by_name_or_phone(): void
    {
        $owner = User::factory()->owner()->create();
        Customer::create(['name' => 'Budi', 'phone' => '08123456789', 'type' => 'reguler']);
        Customer::create(['name' => 'Siti', 'phone' => '08999999999', 'type' => 'reguler']);

        $this->actingAs($owner)->get('/settings/customers?q=budi')
            ->assertOk()->assertSee('Budi')->assertDontSee('Siti');

        $this->actingAs($owner)->get('/settings/customers?q=0899')
            ->assertOk()->assertSee('Siti')->assertDontSee('Budi');
    }

    public function test_active_scope_excludes_inactive_customers(): void
    {
        Customer::create(['name' => 'Aktif', 'phone' => '0811', 'type' => 'reguler', 'is_active' => true]);
        Customer::create(['name' => 'Mati', 'phone' => '0812', 'type' => 'reguler', 'is_active' => false]);

        $this->assertSame(['Aktif'], Customer::active()->pluck('name')->all());
    }

    public function test_owner_can_download_export_xlsx(): void
    {
        Customer::create(['name' => 'Budi', 'phone' => '0812', 'type' => 'vip']);

        $response = $this->actingAs(User::factory()->owner()->create())
            ->get('/settings/customers/export')
            ->assertOk();

        $this->assertStringContainsString(
            'spreadsheetml',
            (string) $response->headers->get('content-type')
        );
    }

    public function test_owner_can_download_import_template(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get('/settings/customers/template')
            ->assertOk();
    }

    public function test_excel_import_creates_customers_and_reports_failed_rows(): void
    {
        $csv = <<<'CSV'
Nama Lengkap,No HP / WhatsApp,Email,Alamat,Kota,Tanggal Lahir,Jenis Kelamin,Tipe,Catatan,Aktif
Budi Santoso,08123456789,budi@example.com,Jl. Merdeka 1,Bandung,1995-08-17,pria,vip,Pelanggan setia,Ya
Siti Aminah,08987654321,,Jl. Sudirman 2,Bekasi,17/08/1990,wanita,reguler,,Tidak
,08120000000,,,,,,,Nama kosong,Tidak
CSV;

        $path = tempnam(sys_get_temp_dir(), 'cust').'.csv';
        file_put_contents($path, $csv);

        try {
            $response = $this->actingAs(User::factory()->owner()->create())
                ->post('/settings/customers/import', [
                    'file' => new UploadedFile($path, 'pelanggan.csv', 'text/csv', null, true),
                ]);

            $response->assertRedirect(route('customers.index'));
        } finally {
            @unlink($path);
        }

        $this->assertSame(2, Customer::count());

        $budi = Customer::where('name', 'Budi Santoso')->firstOrFail();
        $this->assertSame('08123456789', $budi->phone);
        $this->assertSame('vip', $budi->type);
        $this->assertSame('1995-08-17', $budi->birth_date->format('Y-m-d'));
        $this->assertTrue($budi->is_active);

        $siti = Customer::where('name', 'Siti Aminah')->firstOrFail();
        $this->assertSame('reguler', $siti->type);
        $this->assertSame('1990-08-17', $siti->birth_date->format('Y-m-d'));
        $this->assertFalse($siti->is_active);

        $status = session('status');
        $this->assertStringContainsString('2 pelanggan berhasil diimpor', $status);
        $this->assertStringContainsString('1 baris gagal', $status);
    }

    public function test_import_requires_a_valid_file_type(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post('/settings/customers/import', [
                'file' => UploadedFile::fake()->create('pelanggan.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors('file');
    }

    public function test_import_requires_file(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post('/settings/customers/import', [])
            ->assertSessionHasErrors('file');
    }
}
