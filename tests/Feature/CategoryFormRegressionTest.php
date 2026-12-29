<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryFormRegressionTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->category = Category::create(['name' => 'Skincare', 'icon' => 'heart']);
        $this->actingAs(User::factory()->owner()->create());
    }

    public function test_form_sends_zero_when_toggles_are_off(): void
    {
        $this->get('/settings/categories')
            ->assertSee('<input type="hidden" name="is_visible" value="0">', false)
            ->assertSee('<input type="hidden" name="priority" value="0">', false);
    }

    public function test_failed_edit_reopens_as_edit_not_create(): void
    {
        $html = $this->from('/settings/categories')
            ->followingRedirects()
            ->put("/settings/categories/{$this->category->id}", ['category_id' => $this->category->id, 'name' => ''])
            ->getContent();

        $this->assertMatchesRegularExpression(
            '#<form[^>]+action="'.preg_quote(route('categories.update', $this->category), '#').'"[^>]+data-category-modal-form#',
            $html,
        );
    }

    public function test_visibility_filter_lists_only_matching_categories(): void
    {
        Category::create(['name' => 'Arsip', 'icon' => 'box', 'is_visible' => false]);

        $this->get('/settings/categories?show=hidden')->assertSee('Edit Arsip')->assertDontSee('Edit Skincare');
    }
}
