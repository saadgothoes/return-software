<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\Platform;
use App\Enums\ScanType;
use App\Models\Product;
use App\Models\Scan;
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

    public function test_page_without_a_qr_shows_the_scanner(): void
    {
        $this->get(route('dispatch.create'))
            ->assertOk()
            ->assertSee('Scan QR with camera')
            ->assertSee('data-scanner', false);
    }

    public function test_page_with_a_new_qr_asks_for_product_and_platform(): void
    {
        Product::factory()->create(['name' => 'Travel Mug']);

        $this->get(route('dispatch.create', ['qr' => 'QR-1']))
            ->assertOk()
            ->assertSee('QR-1')
            ->assertSee('Travel Mug')
            ->assertSee('DigiDukaan')
            ->assertSee('Markaz');
    }

    public function test_page_reports_a_qr_that_was_already_dispatched(): void
    {
        $scan = Scan::factory()->onPlatform(Platform::Markaz)->create(['qr_id' => 'QR-1']);

        $this->get(route('dispatch.create', ['qr' => 'QR-1']))
            ->assertOk()
            ->assertSee('This QR was already dispatched')
            ->assertSee($scan->product->name)
            ->assertDontSee('Dispatch parcel');
    }

    public function test_dispatching_saves_the_qr_with_product_and_platform_and_takes_one_from_stock(): void
    {
        $product = Product::factory()->withStock(10)->create();

        $this->post(route('dispatch.store'), ['qr_id' => 'QR-1', 'product_id' => $product->id, 'platform' => 'daraz'])
            ->assertRedirect(route('dispatch.create'))
            ->assertSessionHas('success')
            ->assertSessionHas('scan_next', true);

        $this->assertDatabaseHas('scans', [
            'qr_id' => 'QR-1',
            'type' => ScanType::Dispatch->value,
            'product_id' => $product->id,
            'platform' => Platform::Daraz->value,
        ]);
        $this->assertSame(9, $product->fresh()->stock);
    }

    public function test_next_dispatch_page_remembers_the_last_product_and_platform(): void
    {
        $product = Product::factory()->withStock(10)->create();

        $this->post(route('dispatch.store'), ['qr_id' => 'QR-1', 'product_id' => $product->id, 'platform' => 'markaz']);

        $this->get(route('dispatch.create', ['qr' => 'QR-2']))
            ->assertSee('value="'.$product->id.'" selected', false)
            ->assertSee('value="markaz"', false);
    }

    public function test_the_same_qr_cannot_be_dispatched_twice(): void
    {
        $product = Product::factory()->withStock(10)->create();
        $payload = ['qr_id' => 'QR-1', 'product_id' => $product->id, 'platform' => 'daraz'];

        $this->post(route('dispatch.store'), $payload)->assertSessionHasNoErrors();
        $this->post(route('dispatch.store'), [...$payload, 'platform' => 'markaz'])->assertSessionHasErrors('qr_id');

        $this->assertSame(9, $product->fresh()->stock);
        $this->assertSame(1, Scan::query()->where('qr_id', 'QR-1')->count());
    }

    public function test_a_qr_dispatched_for_one_product_cannot_be_dispatched_for_another(): void
    {
        $first = Product::factory()->withStock(10)->create();
        $second = Product::factory()->withStock(10)->create();

        $this->post(route('dispatch.store'), ['qr_id' => 'QR-1', 'product_id' => $first->id, 'platform' => 'daraz']);
        $this->post(route('dispatch.store'), ['qr_id' => 'QR-1', 'product_id' => $second->id, 'platform' => 'daraz'])
            ->assertSessionHasErrors('qr_id');

        $this->assertSame(10, $second->fresh()->stock);
    }

    public function test_dispatch_is_rejected_when_stock_is_zero(): void
    {
        $product = Product::factory()->outOfStock()->create();

        $this->post(route('dispatch.store'), ['qr_id' => 'QR-1', 'product_id' => $product->id, 'platform' => 'daraz'])
            ->assertSessionHasErrors('product_id');

        $this->assertSame(0, $product->fresh()->stock);
        $this->assertDatabaseCount('scans', 0);
    }

    public function test_the_last_unit_can_be_dispatched_and_then_dispatch_is_blocked(): void
    {
        $product = Product::factory()->withStock(1)->create();

        $this->post(route('dispatch.store'), ['qr_id' => 'QR-1', 'product_id' => $product->id, 'platform' => 'daraz'])
            ->assertSessionHasNoErrors();
        $this->post(route('dispatch.store'), ['qr_id' => 'QR-2', 'product_id' => $product->id, 'platform' => 'daraz'])
            ->assertSessionHasErrors('product_id');

        $this->assertSame(0, $product->fresh()->stock);
        $this->assertSame(1, Scan::query()->count());
    }

    public function test_a_rejected_dispatch_does_not_leave_a_scan_behind_so_the_qr_can_be_retried_after_restocking(): void
    {
        $product = Product::factory()->outOfStock()->create();
        $payload = ['qr_id' => 'QR-1', 'product_id' => $product->id, 'platform' => 'daraz'];

        $this->post(route('dispatch.store'), $payload)->assertSessionHasErrors('product_id');

        $this->post(route('stock.store'), ['product_id' => $product->id, 'quantity' => 2]);
        $this->post(route('dispatch.store'), $payload)->assertSessionHasNoErrors();

        $this->assertSame(1, $product->fresh()->stock);
    }

    public function test_rejects_an_unknown_platform_a_missing_product_and_a_missing_qr(): void
    {
        $product = Product::factory()->withStock(10)->create();

        $this->post(route('dispatch.store'), ['qr_id' => 'QR-1', 'product_id' => $product->id, 'platform' => 'amazon'])
            ->assertSessionHasErrors('platform');
        $this->post(route('dispatch.store'), ['qr_id' => 'QR-1', 'platform' => 'daraz'])
            ->assertSessionHasErrors('product_id');
        $this->post(route('dispatch.store'), ['product_id' => $product->id, 'platform' => 'daraz'])
            ->assertSessionHasErrors('qr_id');

        $this->assertSame(10, $product->fresh()->stock);
        $this->assertDatabaseCount('scans', 0);
    }

    public function test_the_qr_id_is_stored_exactly_as_scanned_apart_from_surrounding_spaces(): void
    {
        $product = Product::factory()->withStock(10)->create();

        $this->post(route('dispatch.store'), ['qr_id' => '  https://example.test/p/Ab-12  ', 'product_id' => $product->id, 'platform' => 'daraz']);

        $this->assertDatabaseHas('scans', ['qr_id' => 'https://example.test/p/Ab-12']);
    }
}
