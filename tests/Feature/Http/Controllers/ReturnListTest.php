<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\Platform;
use App\Models\Scan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReturnListTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-12-15 12:00'));
        $this->actingAs(User::factory()->create());
    }

    private function returned(string $id, string $at, Platform $platform = Platform::Daraz): void
    {
        $dispatch = Scan::factory()->onPlatform($platform)->create(['qr_id' => $id]);
        Scan::factory()->returnOf($dispatch)->at(CarbonImmutable::parse($at))->create();
    }

    /**
     * @param  array<string, string>  $query
     * @return array<int, string>
     */
    private function ids(array $query = []): array
    {
        return $this->get(route('returns.index', $query))->assertOk()->viewData('returns')->pluck('qr_id')->all();
    }

    public function test_lists_the_month_with_daily_counts(): void
    {
        $this->returned('A-1', '2026-12-03 23:50');
        $this->returned('A-2', '2026-12-10 09:00', Platform::Markaz);
        $this->returned('OLD-1', '2026-11-30 10:00');

        $this->assertSame(['A-2', 'A-1'], $this->ids());
        $this->assertSame(['OLD-1'], $this->ids(['month' => '2026-11']));
        $this->assertSame(1, (int) $this->get(route('returns.index'))->viewData('dailyCounts')['2026-12-03']);
    }

    public function test_filters_by_day_and_courier(): void
    {
        $this->returned('A-1', '2026-12-03 10:00');
        $this->returned('A-2', '2026-12-10 09:00', Platform::Markaz);

        $this->assertSame(['A-1'], $this->ids(['date' => '2026-12-03']));
        $this->assertSame(['A-2'], $this->ids(['platform' => 'markaz']));
        $this->assertSame([], $this->ids(['date' => '2026-12-03', 'platform' => 'markaz']));
    }

    public function test_rejects_a_bad_month(): void
    {
        $this->get(route('returns.index', ['month' => 'soon']))->assertSessionHasErrors('month');
    }
}
