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
            'stock' => 50,
            'notes' => 'Fits the 14 Pro',
            ...$overrides,
        ];
    }

    public function test_creating_a_product_puts_the_first_stock_into_current_stock_and_history(): void
    {
        $this->post(route('products.store'), $this->validPayload())
            ->assertRedirect(route('products.index'));

        $product = Product::query()->sole();

        $this->assertSame(50, $product->stock);
        $this->assertSame(5, $product->low_stock_level);
        $this->assertDatabaseHas('stock_additions', ['product_id' => $product->id, 'quantity' => 50]);
    }

    public function test_a_product_can_start_with_zero_stock(): void
    {
        $this->post(route('products.store'), $this->validPayload(['stock' => 0]))->assertSessionHasNoErrors();

        $this->assertDatabaseCount('stock_additions', 0);
        $this->assertDatabaseHas('products', ['name' => 'Phone Case Blue', 'stock' => 0]);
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

    public function test_editing_can_add_more_stock_and_logs_it(): void
    {
        $product = Product::factory()->withStock(7)->create();

        $this->put(route('products.update', $product), $this->validPayload(['add_stock' => 50]))
            ->assertSessionHasNoErrors();

        $this->assertSame(57, $product->fresh()->stock);
        $this->assertDatabaseHas('stock_additions', ['product_id' => $product->id, 'quantity' => 50]);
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
