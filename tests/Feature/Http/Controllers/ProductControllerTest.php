<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    /**
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return [
            'name' => 'Phone Case Blue',
            'sku' => 'PC-BLUE',
            'weight_grams' => 120,
            'cost_price' => '250.00',
            'sale_price' => '699.50',
            'low_stock_level' => 8,
            'notes' => 'Fits the 14 Pro',
            ...$overrides,
        ];
    }

    public function test_creating_a_product_saves_it_with_zero_stock(): void
    {
        $this->post(route('products.store'), $this->validPayload())
            ->assertRedirect(route('products.index'));

        $this->assertDatabaseHas('products', [
            'name' => 'Phone Case Blue',
            'weight_grams' => 120,
            'low_stock_level' => 8,
            'stock' => 0,
        ]);
    }

    public function test_creating_a_product_requires_a_name_and_a_positive_weight(): void
    {
        $this->post(route('products.store'), $this->validPayload(['name' => '', 'weight_grams' => 0]))
            ->assertSessionHasErrors(['name', 'weight_grams']);

        $this->assertDatabaseCount('products', 0);
    }

    public function test_creating_a_product_rejects_a_duplicate_name_and_sku(): void
    {
        Product::factory()->create(['name' => 'Phone Case Blue', 'sku' => 'PC-BLUE']);

        $this->post(route('products.store'), $this->validPayload())
            ->assertSessionHasErrors(['name', 'sku']);

        $this->assertDatabaseCount('products', 1);
    }

    public function test_stock_cannot_be_set_through_the_product_form(): void
    {
        $this->post(route('products.store'), $this->validPayload(['stock' => 999]));

        $this->assertDatabaseHas('products', ['name' => 'Phone Case Blue', 'stock' => 0]);
    }

    public function test_editing_a_product_updates_its_details_but_not_its_stock(): void
    {
        $product = Product::factory()->withStock(7)->create(['name' => 'Old name', 'sku' => 'KEEP-ME']);

        $this->put(route('products.update', $product), $this->validPayload(['sku' => 'KEEP-ME', 'stock' => 500]))
            ->assertRedirect(route('products.index'));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Phone Case Blue',
            'weight_grams' => 120,
            'stock' => 7,
        ]);
    }

    public function test_edit_page_shows_the_saved_details(): void
    {
        $product = Product::factory()->create(['name' => 'Travel Mug', 'weight_grams' => 340]);

        $this->get(route('products.edit', $product))
            ->assertOk()
            ->assertSee('Travel Mug')
            ->assertSee('340');
    }

    public function test_index_lists_products_and_filters_by_search(): void
    {
        Product::factory()->create(['name' => 'Travel Mug']);
        Product::factory()->create(['name' => 'Phone Case']);

        $this->get(route('products.index'))->assertSee('Travel Mug')->assertSee('Phone Case');

        $this->get(route('products.index', ['q' => 'mug']))
            ->assertSee('Travel Mug')
            ->assertDontSee('Phone Case');
    }
}
