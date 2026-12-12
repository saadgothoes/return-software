<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\Platform;
use App\Enums\ReturnCondition;
use App\Models\Scan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScanControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_searching_a_qr_id_shows_its_dispatch_and_its_return(): void
    {
        $dispatch = Scan::factory()->create(['qr_id' => 'DZ-100234']);
        Scan::factory()->returnOf($dispatch, ReturnCondition::Damaged)->create();
        Scan::factory()->create(['qr_id' => 'DZ-999999']);

        $response = $this->get(route('scans.index', ['qr' => '100234']))->assertOk();

        $response->assertSee('DZ-100234')->assertDontSee('DZ-999999');
        $this->assertCount(2, $response->viewData('scans'));
        $response->assertSee('Dispatch')->assertSee('Return · Damaged');
    }

    public function test_wildcard_characters_in_the_search_are_matched_literally(): void
    {
        Scan::factory()->create(['qr_id' => 'AB-1']);
        Scan::factory()->create(['qr_id' => '50%OFF']);
        Scan::factory()->create(['qr_id' => 'A_B']);
        Scan::factory()->create(['qr_id' => 'AXB']);

        $this->assertSame(['50%OFF'], $this->get(route('scans.index', ['qr' => '%']))->viewData('scans')->pluck('qr_id')->all());
        $this->assertSame(['A_B'], $this->get(route('scans.index', ['qr' => 'A_B']))->viewData('scans')->pluck('qr_id')->all());
    }

    public function test_filters_by_type(): void
    {
        $good = Scan::factory()->create(['qr_id' => 'QR-GOOD']);
        $bad = Scan::factory()->create(['qr_id' => 'QR-BAD']);
        Scan::factory()->returnOf($good, ReturnCondition::Good)->create();
        Scan::factory()->returnOf($bad, ReturnCondition::Damaged)->create();

        $count = fn (string $type) => $this->get(route('scans.index', ['type' => $type]))->viewData('scans')->total();

        $this->assertSame(2, $count('dispatch'));
        $this->assertSame(2, $count('return'));
        $this->assertSame(1, $count('damaged'));
    }

    public function test_filters_by_platform_and_date_range(): void
    {
        Scan::factory()->onPlatform(Platform::Daraz)->at(CarbonImmutable::parse('2026-12-02 10:00'))->create(['qr_id' => 'QR-A']);
        Scan::factory()->onPlatform(Platform::Markaz)->at(CarbonImmutable::parse('2026-12-08 10:00'))->create(['qr_id' => 'QR-B']);

        $this->get(route('scans.index', ['platform' => 'markaz']))->assertSee('QR-B')->assertDontSee('QR-A');
        $this->get(route('scans.index', ['from' => '2026-12-01', 'to' => '2026-12-03']))->assertSee('QR-A')->assertDontSee('QR-B');
    }

    public function test_rejects_an_unknown_type_or_platform(): void
    {
        $this->get(route('scans.index', ['type' => 'refund']))->assertSessionHasErrors('type');
        $this->get(route('scans.index', ['platform' => 'amazon']))->assertSessionHasErrors('platform');
    }
}
