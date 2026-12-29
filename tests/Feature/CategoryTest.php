<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_guest_cannot_access_categories(): void
    {
        $this->get('/settings/categories')->assertRedirect();
    }

    public function test_kasir_cannot_access_categories(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->get('/settings/categories')
            ->assertForbidden();
    }

    public function test_owner_can_see_categories_with_stats(): void
    {
        Category::create(['name' => 'Skincare', 'icon' => 'tag', 'is_visible' => true]);
        Category::create(['name' => 'Fashion', 'icon' => 'bag', 'is_visible' => false]);

        $this->actingAs(User::factory()->owner()->create())
            ->get('/settings/categories')
            ->assertOk()
            ->assertSee('Kelola Kategori')
            ->assertSee('Skincare')
            ->assertSee('Fashion')
            ->assertSee('Total Kategori')
            ->assertSee('Terlihat')
            ->assertSee('Tersembunyi');
    }

    public function test_owner_can_create_category(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post('/settings/categories', [
                'name' => 'Skincare',
                'icon' => 'heart',
                'priority' => 1,
                'is_visible' => 1,
            ])
            ->assertRedirect(route('categories.index'));

        $category = Category::firstOrFail();
        $this->assertSame('Skincare', $category->name);
        $this->assertSame('heart', $category->icon);
        $this->assertNotNull($category->uuid);
        $this->assertTrue($category->is_visible);
    }

    public function test_category_name_is_required(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post('/settings/categories', ['name' => ''])
            ->assertSessionHasErrors('name');
    }

    public function test_inline_quick_add_returns_json_for_ajax_requests(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->postJson('/settings/categories', ['name' => 'Aksesoris'])
            ->assertCreated()
            ->assertJsonPath('category.name', 'Aksesoris')
            ->assertJsonStructure(['category' => ['id', 'name', 'icon']]);

        $this->assertDatabaseHas('categories', ['name' => 'Aksesoris', 'icon' => 'tag']);
    }

    public function test_inline_quick_add_rejects_duplicate_name_as_json(): void
    {
        Category::create(['name' => 'Skincare']);

        $this->actingAs(User::factory()->owner()->create())
            ->postJson('/settings/categories', ['name' => 'Skincare'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_duplicate_category_name_is_rejected(): void
    {
        Category::create(['name' => 'Skincare']);

        $this->actingAs(User::factory()->owner()->create())
            ->post('/settings/categories', ['name' => 'Skincare'])
            ->assertSessionHasErrors('name');
    }

    public function test_owner_can_update_category(): void
    {
        $category = Category::create(['name' => 'Skincare', 'icon' => 'tag', 'is_visible' => true]);

        $this->actingAs(User::factory()->owner()->create())
            ->put("/settings/categories/{$category->id}", [
                'name' => 'Skincare & Body',
                'icon' => 'star',
                'is_visible' => 0,
            ])
            ->assertRedirect(route('categories.index'));

        $category->refresh();
        $this->assertSame('Skincare & Body', $category->name);
        $this->assertSame('star', $category->icon);
        $this->assertFalse($category->is_visible);
    }

    public function test_owner_can_toggle_visibility(): void
    {
        $category = Category::create(['name' => 'Skincare', 'is_visible' => true]);

        $this->actingAs(User::factory()->owner()->create())
            ->post("/settings/categories/{$category->id}/toggle")
            ->assertRedirect(route('categories.index'));

        $this->assertFalse($category->fresh()->is_visible);
    }

    public function test_owner_can_delete_category(): void
    {
        $category = Category::create(['name' => 'Skincare']);

        $this->actingAs(User::factory()->owner()->create())
            ->delete("/settings/categories/{$category->id}")
            ->assertRedirect(route('categories.index'));

        $this->assertSoftDeleted('categories', ['id' => $category->id]);
    }

    public function test_visible_scope_excludes_hidden_categories(): void
    {
        Category::create(['name' => 'Skincare', 'is_visible' => true]);
        Category::create(['name' => 'Fashion', 'is_visible' => false]);

        $this->assertSame(['Skincare'], Category::visible()->pluck('name')->all());
    }
}
