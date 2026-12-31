<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\Platform;
use App\Enums\ScanType;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DispatchControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    /**
     * @return array{product_id: int, platform: string, quantity: int}
     */
    private function payload(Product $product, int $quantity = 1, string $platform = 'daraz'): array
    {
        return ['product_id' => $product->id, 'platform' => $platform, 'quantity' => $quantity];
    }

    public function test_page_asks_for_product_quantity_and_courier_without_a_scanner(): void
    {
        Product::factory()->create(['name' => 'Travel Mug']);

        $this->get(route('dispatch.create'))
            ->assertOk()
            ->assertSee('Travel Mug')
            ->assertSee('How many parcels?')
            ->assertSee('DigiDukaan')
            ->assertDontSee('data-scanner', false);
    }

    public function test_dispatching_takes_the_quantity_from_stock_and_logs_one_entry(): void
    {
        $product = Product::factory()->withStock(10)->create();

        $this->post(route('dispatch.store'), $this->payload($product, 4, 'markaz'))
            ->assertRedirect(route('dispatch.create'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('scans', [
            'qr_id' => null,
            'type' => ScanType::Dispatch->value,
            'product_id' => $product->id,
            'platform' => Platform::Markaz->value,
            'quantity' => 4,
        ]);
        $this->assertSame(6, $product->fresh()->stock);
    }

    public function test_the_whole_stock_can_be_dispatched_over_several_entries(): void
    {
        $product = Product::factory()->withStock(10)->create();

        $this->post(route('dispatch.store'), $this->payload($product, 6))->assertSessionHasNoErrors();
        $this->post(route('dispatch.store'), $this->payload($product, 4))->assertSessionHasNoErrors();

        $this->assertSame(0, $product->fresh()->stock);
        $this->assertDatabaseCount('scans', 2);
    }

    public function test_more_than_the_stock_cannot_be_dispatched(): void
    {
        $product = Product::factory()->withStock(3)->create();

        $this->post(route('dispatch.store'), $this->payload($product, 4))->assertSessionHasErrors('quantity');

        $this->assertSame(3, $product->fresh()->stock);
        $this->assertDatabaseCount('scans', 0);
    }

    public function test_rejects_a_bad_quantity_platform_or_missing_product(): void
    {
        $product = Product::factory()->withStock(10)->create();

        $this->post(route('dispatch.store'), $this->payload($product, 0))->assertSessionHasErrors('quantity');
        $this->post(route('dispatch.store'), $this->payload($product, 1, 'amazon'))->assertSessionHasErrors('platform');
        $this->post(route('dispatch.store'), ['platform' => 'daraz', 'quantity' => 1])->assertSessionHasErrors('product_id');

        $this->assertSame(10, $product->fresh()->stock);
        $this->assertDatabaseCount('scans', 0);
    }

    public function test_todays_counts_add_up_the_quantities(): void
    {
        $product = Product::factory()->withStock(10)->create();

        $this->post(route('dispatch.store'), $this->payload($product, 3));
        $this->post(route('dispatch.store'), $this->payload($product, 2));

        $this->assertSame(5, $this->get(route('dispatch.create'))->viewData('todayByPlatform')->sum('dispatches'));
    }
}
