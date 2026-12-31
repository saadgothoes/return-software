<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\Platform;
use App\Enums\ReturnCondition;
use App\Enums\ScanType;
use App\Models\Product;
use App\Models\Scan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReturnControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    private function product(int $stock = 9): Product
    {
        return Product::factory()->withStock($stock)->create(['name' => 'Travel Mug']);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Product $product, string $condition = 'good', string $platform = 'markaz'): array
    {
        return ['qr_id' => 'QR-1', 'product_id' => $product->id, 'platform' => $platform, 'condition' => $condition];
    }

    public function test_page_without_a_qr_shows_the_scanner(): void
    {
        $this->get(route('returns.create'))->assertOk()->assertSee('Scan QR with camera');
    }

    public function test_page_with_a_new_id_asks_for_product_courier_and_condition(): void
    {
        $this->product();

        $this->get(route('returns.create', ['qr' => 'QR-1']))
            ->assertOk()
            ->assertSee('Travel Mug')
            ->assertSee('Markaz')
            ->assertSee('value="good"', false)
            ->assertSee('value="damaged"', false);
    }

    public function test_page_reports_a_parcel_that_was_already_returned(): void
    {
        $this->post(route('returns.store'), $this->payload($this->product()));

        $this->get(route('returns.create', ['qr' => 'QR-1']))
            ->assertOk()
            ->assertSee('This parcel was already returned')
            ->assertDontSee('value="good"', false);
    }

    public function test_good_return_adds_one_to_stock_and_saves_the_id(): void
    {
        $product = $this->product();

        $this->post(route('returns.store'), $this->payload($product))
            ->assertRedirect(route('returns.create'))
            ->assertSessionHas('success')
            ->assertSessionHas('scan_next', true);

        $this->assertSame(10, $product->fresh()->stock);
        $this->assertDatabaseHas('scans', [
            'qr_id' => 'QR-1',
            'type' => ScanType::Return->value,
            'return_condition' => ReturnCondition::Good->value,
            'product_id' => $product->id,
            'platform' => Platform::Markaz->value,
            'quantity' => 1,
        ]);
    }

    public function test_damaged_return_does_not_change_stock_and_goes_to_the_damage_list(): void
    {
        $product = $this->product();

        $this->post(route('returns.store'), [...$this->payload($product, 'damaged', 'digidukaan'), 'note' => 'Handle broken'])
            ->assertSessionHasNoErrors();

        $this->assertSame(9, $product->fresh()->stock);
        $this->get(route('damages.index'))->assertSee('Travel Mug')->assertSee('QR-1')->assertSee('Handle broken');
    }

    public function test_an_id_cannot_be_returned_twice(): void
    {
        $product = $this->product();

        $this->post(route('returns.store'), $this->payload($product))->assertSessionHasNoErrors();
        $this->post(route('returns.store'), $this->payload($product))->assertSessionHasErrors('qr_id');

        $this->assertSame(10, $product->fresh()->stock);
        $this->assertSame(1, Scan::query()->returns()->count());
    }

    public function test_rejects_a_missing_product_courier_or_condition(): void
    {
        $product = $this->product();

        $this->post(route('returns.store'), ['qr_id' => 'QR-1'])->assertSessionHasErrors(['product_id', 'platform', 'condition']);
        $this->post(route('returns.store'), $this->payload($product, 'lost'))->assertSessionHasErrors('condition');

        $this->assertSame(9, $product->fresh()->stock);
        $this->assertDatabaseCount('scans', 0);
    }
}
