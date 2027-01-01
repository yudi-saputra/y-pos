<?php

namespace Tests\Feature;

use App\Models\Category;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    /** Tanpa uuid, sinkronisasi di perangkat gagal total. */
    public function test_seeded_categories_have_a_uuid(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(3, Category::query()->whereNotNull('uuid')->count());
    }
}
