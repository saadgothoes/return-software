<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\Platform;
use App\Enums\ReturnCondition;
use App\Models\Scan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DamageControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    private function damaged(string $qr, Platform $platform, string $at, ?string $note = null): Scan
    {
        $dispatch = Scan::factory()->onPlatform($platform)->create(['qr_id' => $qr]);

        return Scan::factory()
            ->returnOf($dispatch, ReturnCondition::Damaged)
            ->at(CarbonImmutable::parse($at))
            ->create(['note' => $note]);
    }

    public function test_lists_date_product_platform_qr_id_and_note_of_each_damaged_return(): void
    {
        $damage = $this->damaged('QR-DMG-1', Platform::Markaz, '2026-12-10 14:30', 'Screen cracked');

        $this->get(route('damages.index'))
            ->assertOk()
            ->assertSee('10 Dec 2026')
            ->assertSee($damage->product->name)
            ->assertSee('Markaz')
            ->assertSee('QR-DMG-1')
            ->assertSee('Screen cracked');
    }

    public function test_leaves_out_dispatches_and_good_returns(): void
    {
        $dispatchOnly = Scan::factory()->create(['qr_id' => 'QR-ONLY-DISPATCHED']);
        $good = Scan::factory()->create(['qr_id' => 'QR-GOOD']);
        Scan::factory()->returnOf($good, ReturnCondition::Good)->create();

        $this->get(route('damages.index'))
            ->assertOk()
            ->assertDontSee($dispatchOnly->qr_id)
            ->assertDontSee('QR-GOOD')
            ->assertSee('No damaged parcels found');
    }

    public function test_filters_by_platform_and_date_range(): void
    {
        $this->damaged('QR-A', Platform::Daraz, '2026-12-02 10:00');
        $this->damaged('QR-B', Platform::Markaz, '2026-12-08 10:00');
        $this->damaged('QR-C', Platform::Daraz, '2026-12-09 10:00');

        $this->get(route('damages.index', ['platform' => 'daraz']))
            ->assertSee('QR-A')->assertSee('QR-C')->assertDontSee('QR-B');

        $this->get(route('damages.index', ['from' => '2026-12-05', 'to' => '2026-12-08']))
            ->assertSee('QR-B')->assertDontSee('QR-A')->assertDontSee('QR-C');
    }
}
