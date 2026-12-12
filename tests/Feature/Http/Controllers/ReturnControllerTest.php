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

    private function dispatched(string $qr = 'QR-1', int $stock = 9, Platform $platform = Platform::Daraz): Scan
    {
        return Scan::factory()
            ->for(Product::factory()->withStock($stock)->state(['name' => 'Travel Mug']))
            ->onPlatform($platform)
            ->create(['qr_id' => $qr]);
    }

    public function test_page_without_a_qr_shows_the_scanner(): void
    {
        $this->get(route('returns.create'))->assertOk()->assertSee('Scan QR with camera');
    }

    public function test_page_shows_the_product_and_platform_of_the_dispatched_qr_with_both_buttons(): void
    {
        $this->dispatched(platform: Platform::Markaz);

        $this->get(route('returns.create', ['qr' => 'QR-1']))
            ->assertOk()
            ->assertSee('Travel Mug')
            ->assertSee('Markaz')
            ->assertSee('Theek hai')
            ->assertSee('Damaged');
    }

    public function test_page_reports_a_qr_that_was_never_dispatched(): void
    {
        $this->get(route('returns.create', ['qr' => 'QR-404']))
            ->assertOk()
            ->assertSee('This QR was never dispatched')
            ->assertDontSee('Theek hai');
    }

    public function test_page_reports_a_parcel_that_was_already_returned(): void
    {
        $dispatch = $this->dispatched();
        Scan::factory()->returnOf($dispatch, ReturnCondition::Damaged)->create();

        $this->get(route('returns.create', ['qr' => 'QR-1']))
            ->assertOk()
            ->assertSee('This parcel was already returned')
            ->assertDontSee('Theek hai');
    }

    public function test_theek_hai_return_adds_one_to_stock_and_copies_product_and_platform(): void
    {
        $dispatch = $this->dispatched(platform: Platform::Markaz);

        $this->post(route('returns.store'), ['qr_id' => 'QR-1', 'condition' => 'good'])
            ->assertRedirect(route('returns.create'))
            ->assertSessionHas('success')
            ->assertSessionHas('scan_next', true);

        $this->assertSame(10, $dispatch->product->fresh()->stock);
        $this->assertDatabaseHas('scans', [
            'qr_id' => 'QR-1',
            'type' => ScanType::Return->value,
            'return_condition' => ReturnCondition::Good->value,
            'product_id' => $dispatch->product_id,
            'platform' => Platform::Markaz->value,
        ]);
    }

    public function test_damaged_return_does_not_change_stock_and_goes_to_the_damage_list(): void
    {
        $dispatch = $this->dispatched(platform: Platform::DigiDukaan);

        $this->post(route('returns.store'), ['qr_id' => 'QR-1', 'condition' => 'damaged', 'note' => 'Handle broken'])
            ->assertSessionHasNoErrors();

        $this->assertSame(9, $dispatch->product->fresh()->stock);

        $this->get(route('damages.index'))
            ->assertOk()
            ->assertSee('Travel Mug')
            ->assertSee('DigiDukaan')
            ->assertSee('QR-1')
            ->assertSee('Handle broken');
    }

    public function test_a_qr_that_was_never_dispatched_cannot_be_returned(): void
    {
        $product = Product::factory()->withStock(5)->create();

        $this->post(route('returns.store'), ['qr_id' => 'QR-404', 'condition' => 'good'])
            ->assertSessionHasErrors('qr_id');

        $this->assertSame(5, $product->fresh()->stock);
        $this->assertDatabaseCount('scans', 0);
    }

    public function test_a_parcel_cannot_be_returned_twice_and_stock_is_added_only_once(): void
    {
        $dispatch = $this->dispatched();

        $this->post(route('returns.store'), ['qr_id' => 'QR-1', 'condition' => 'good'])->assertSessionHasNoErrors();
        $this->post(route('returns.store'), ['qr_id' => 'QR-1', 'condition' => 'good'])->assertSessionHasErrors('qr_id');

        $this->assertSame(10, $dispatch->product->fresh()->stock);
        $this->assertSame(1, Scan::query()->returns()->count());
    }

    public function test_a_damaged_parcel_cannot_be_returned_again_as_good(): void
    {
        $dispatch = $this->dispatched();

        $this->post(route('returns.store'), ['qr_id' => 'QR-1', 'condition' => 'damaged']);
        $this->post(route('returns.store'), ['qr_id' => 'QR-1', 'condition' => 'good'])->assertSessionHasErrors('qr_id');

        $this->assertSame(9, $dispatch->product->fresh()->stock);
    }

    public function test_a_returned_qr_cannot_be_dispatched_again(): void
    {
        $dispatch = $this->dispatched();

        $this->post(route('returns.store'), ['qr_id' => 'QR-1', 'condition' => 'good']);
        $this->post(route('dispatch.store'), ['qr_id' => 'QR-1', 'product_id' => $dispatch->product_id, 'platform' => 'daraz'])
            ->assertSessionHasErrors('qr_id');

        $this->assertSame(10, $dispatch->product->fresh()->stock);
    }

    public function test_rejects_a_missing_or_unknown_condition(): void
    {
        $dispatch = $this->dispatched();

        $this->post(route('returns.store'), ['qr_id' => 'QR-1'])->assertSessionHasErrors('condition');
        $this->post(route('returns.store'), ['qr_id' => 'QR-1', 'condition' => 'lost'])->assertSessionHasErrors('condition');

        $this->assertSame(9, $dispatch->product->fresh()->stock);
        $this->assertSame(0, Scan::query()->returns()->count());
    }
}
