<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockAdditionControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_adding_stock_increases_the_current_stock_and_keeps_a_history_row(): void
    {
        $product = Product::factory()->withStock(10)->create();

        $this->post(route('stock.store'), ['product_id' => $product->id, 'quantity' => 25, 'note' => 'New batch'])
            ->assertRedirect(route('stock.create'))
            ->assertSessionHas('success');

        $this->assertSame(35, $product->fresh()->stock);
        $this->assertDatabaseHas('stock_additions', ['product_id' => $product->id, 'quantity' => 25, 'note' => 'New batch']);
    }

    public function test_adding_stock_twice_adds_both_quantities(): void
    {
        $product = Product::factory()->outOfStock()->create();

        $this->post(route('stock.store'), ['product_id' => $product->id, 'quantity' => 5]);
        $this->post(route('stock.store'), ['product_id' => $product->id, 'quantity' => 3]);

        $this->assertSame(8, $product->fresh()->stock);
    }

    public function test_rejects_a_zero_negative_or_non_numeric_quantity(): void
    {
        $product = Product::factory()->withStock(10)->create();

        foreach ([0, -5, 'abc', 1.5, ''] as $quantity) {
            $this->post(route('stock.store'), ['product_id' => $product->id, 'quantity' => $quantity])
                ->assertSessionHasErrors('quantity');
        }

        $this->assertSame(10, $product->fresh()->stock);
        $this->assertDatabaseCount('stock_additions', 0);
    }

    public function test_rejects_an_unknown_product(): void
    {
        $this->post(route('stock.store'), ['product_id' => 999, 'quantity' => 5])
            ->assertSessionHasErrors('product_id');
    }

    public function test_page_preselects_the_product_from_the_low_stock_link(): void
    {
        $product = Product::factory()->create(['name' => 'Travel Mug']);

        $this->get(route('stock.create', ['product' => $product->id]))
            ->assertOk()
            ->assertSee('value="'.$product->id.'" selected', false);
    }

    public function test_page_asks_for_a_product_first_when_there_are_none(): void
    {
        $this->get(route('stock.create'))->assertOk()->assertSee('Add a product');
    }
}
