<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Product;
use App\Models\StockAddition;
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

    public function test_correcting_an_entry_moves_the_stock_by_the_difference(): void
    {
        $product = Product::factory()->outOfStock()->create();
        $this->post(route('stock.store'), ['product_id' => $product->id, 'quantity' => 500]);
        $addition = StockAddition::query()->sole();

        $this->put(route('stock.update', $addition), ['quantity' => 50, 'note' => 'Typed wrong'])
            ->assertRedirect(route('products.show', $product));

        $this->assertSame(50, $product->fresh()->stock);
        $this->assertDatabaseHas('stock_additions', ['id' => $addition->id, 'quantity' => 50, 'note' => 'Typed wrong']);

        $this->put(route('stock.update', $addition), ['quantity' => 70]);

        $this->assertSame(70, $product->fresh()->stock);
    }

    public function test_deleting_an_entry_takes_its_units_back_out(): void
    {
        $product = Product::factory()->withStock(10)->create();
        $this->post(route('stock.store'), ['product_id' => $product->id, 'quantity' => 40]);

        $this->delete(route('stock.destroy', StockAddition::query()->sole()))
            ->assertRedirect(route('products.show', $product));

        $this->assertSame(10, $product->fresh()->stock);
        $this->assertDatabaseCount('stock_additions', 0);
    }

    public function test_cannot_take_back_units_that_are_no_longer_in_stock(): void
    {
        $product = Product::factory()->outOfStock()->create();
        $this->post(route('stock.store'), ['product_id' => $product->id, 'quantity' => 20]);
        $this->post(route('dispatch.store'), ['product_id' => $product->id, 'platform' => 'daraz', 'quantity' => 15]);
        $addition = StockAddition::query()->sole();

        $this->put(route('stock.update', $addition), ['quantity' => 1])->assertSessionHasErrors('quantity');
        $this->delete(route('stock.destroy', $addition))->assertSessionHasErrors('quantity');

        $this->assertSame(5, $product->fresh()->stock);
        $this->assertSame(20, $addition->fresh()->quantity);
    }

    public function test_another_user_cannot_see_or_change_an_entry(): void
    {
        $product = Product::factory()->outOfStock()->create();
        $this->post(route('stock.store'), ['product_id' => $product->id, 'quantity' => 20]);
        $addition = StockAddition::query()->sole();

        $this->actingAs(User::factory()->create());

        $this->get(route('stock.edit', $addition))->assertNotFound();
        $this->put(route('stock.update', $addition), ['quantity' => 1])->assertNotFound();
        $this->delete(route('stock.destroy', $addition))->assertNotFound();

        $this->assertDatabaseHas('stock_additions', ['id' => $addition->id, 'quantity' => 20]);
    }

    public function test_the_product_page_and_edit_page_offer_the_correction(): void
    {
        $product = Product::factory()->outOfStock()->create();
        $this->post(route('stock.store'), ['product_id' => $product->id, 'quantity' => 20]);
        $addition = StockAddition::query()->sole();

        $this->get(route('products.show', $product))->assertOk()->assertSee(route('stock.edit', $addition));
        $this->get(route('stock.edit', $addition))->assertOk()->assertSee('Delete this entry');
    }
}
