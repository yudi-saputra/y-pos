<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::factory()->owner()->create([
            'name' => 'Owner Y-POS',
            'email' => 'owner@ypos.com',
            'password' => 'password',
        ]);

        // Kategori contoh (CLAUDE.md: migrate --seed).
        foreach (['Skincare' => 'heart', 'Flatshoes' => 'bag', 'Fashion' => 'star'] as $name => $icon) {
            Category::create(['name' => $name, 'icon' => $icon]);
        }
    }
}
