<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Product;
use App\Models\StockAddition;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockCorrectionControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_stock_entered_too_high_can_be_lowered_directly_and_the_history_shows_it(): void
    {
        $product = Product::factory()->withStock(500)->create();

        $this->put(route('products.stock', $product), ['correct_stock' => 50, 'seen' => 500])
            ->assertRedirect(route('products.show', $product))
            ->assertSessionHas('success');

        $this->assertSame(50, $product->fresh()->stock);
        $this->assertDatabaseHas('stock_additions', ['product_id' => $product->id, 'quantity' => -450]);

        $correction = StockAddition::query()->sole();
        $this->get(route('products.show', $product))->assertOk()->assertSee('−450')->assertDontSee(route('stock.edit', $correction));
        $this->get(route('stock.create'))->assertOk()->assertSee('−450');
        $this->get(route('stock.edit', $correction))->assertNotFound();
        $this->put(route('stock.update', $correction), ['quantity' => 5])->assertNotFound();
    }

    public function test_stock_can_be_raised_or_set_to_zero(): void
    {
        $product = Product::factory()->withStock(10)->create();

        $this->put(route('products.stock', $product), ['correct_stock' => 25, 'seen' => 10]);
        $this->assertSame(25, $product->fresh()->stock);

        $this->put(route('products.stock', $product), ['correct_stock' => 0, 'seen' => 25]);
        $this->assertSame(0, $product->fresh()->stock);
    }

    public function test_saving_the_same_number_adds_no_history(): void
    {
        $product = Product::factory()->withStock(10)->create();

        $this->put(route('products.stock', $product), ['correct_stock' => 10, 'seen' => 10])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('stock_additions', 0);
    }

    public function test_is_refused_when_the_stock_changed_since_the_page_was_opened(): void
    {
        $product = Product::factory()->withStock(95)->create();

        $this->put(route('products.stock', $product), ['correct_stock' => 50, 'seen' => 100])->assertSessionHasErrors('correct_stock');

        $this->assertSame(95, $product->fresh()->stock);
        $this->assertDatabaseCount('stock_additions', 0);
    }

    public function test_rejects_negative_and_non_numeric_stock(): void
    {
        $product = Product::factory()->withStock(10)->create();

        foreach ([-1, 'abc', '', 1.5] as $stock) {
            $this->put(route('products.stock', $product), ['correct_stock' => $stock, 'seen' => 10])->assertSessionHasErrors('correct_stock');
        }

        $this->assertSame(10, $product->fresh()->stock);
    }

    public function test_another_users_product_cannot_be_corrected(): void
    {
        $product = Product::factory()->withStock(10)->create();

        $this->actingAs(User::factory()->create());

        $this->put(route('products.stock', $product), ['correct_stock' => 1, 'seen' => 10])->assertNotFound();
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 10]);
    }
}
