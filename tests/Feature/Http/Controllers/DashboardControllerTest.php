<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\Platform;
use App\Enums\ReturnCondition;
use App\Models\Product;
use App\Models\Scan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
        $this->travelTo(CarbonImmutable::parse('2026-12-15 12:00:00'));
    }

    private function dispatch(string $at, Platform $platform = Platform::Daraz, ?Product $product = null): Scan
    {
        return Scan::factory()
            ->when($product, fn ($factory) => $factory->state(['product_id' => $product->id]))
            ->onPlatform($platform)
            ->at(CarbonImmutable::parse($at))
            ->create();
    }

    private function returnOf(Scan $dispatch, string $at, ReturnCondition $condition): Scan
    {
        return Scan::factory()->returnOf($dispatch, $condition)->at(CarbonImmutable::parse($at))->create();
    }

    public function test_shows_the_product_count_and_the_current_stock_of_every_product(): void
    {
        Product::factory()->withStock(12)->create(['name' => 'Travel Mug']);
        Product::factory()->withStock(30)->create(['name' => 'Phone Case']);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('productCount', 2)
            ->assertViewHas('unitsInStock', 42)
            ->assertSeeInOrder(['Phone Case', '30', 'Travel Mug', '12']);
    }

    public function test_counts_today_and_this_month_for_dispatch_return_and_damage(): void
    {
        $product = Product::factory()->create();

        $todayOne = $this->dispatch('2026-12-15 09:00', product: $product);
        $todayTwo = $this->dispatch('2026-12-15 10:00', product: $product);
        $earlierThisMonth = $this->dispatch('2026-12-03 10:00', product: $product);
        $lastMonth = $this->dispatch('2026-11-30 23:59', product: $product);

        $this->returnOf($todayOne, '2026-12-15 11:00', ReturnCondition::Good);
        $this->returnOf($todayTwo, '2026-12-15 11:30', ReturnCondition::Damaged);
        $this->returnOf($earlierThisMonth, '2026-12-04 11:00', ReturnCondition::Damaged);
        $this->returnOf($lastMonth, '2026-12-01 08:00', ReturnCondition::Good);

        $this->get(route('dashboard'))
            ->assertViewHas('today', ['dispatches' => 2, 'returns' => 2, 'damaged' => 1])
            ->assertViewHas('month', ['dispatches' => 3, 'returns' => 4, 'damaged' => 2]);
    }

    public function test_breaks_dispatch_return_and_damage_down_by_platform(): void
    {
        $daraz = $this->dispatch('2026-12-10 10:00', Platform::Daraz);
        $this->dispatch('2026-12-10 11:00', Platform::Daraz);
        $markaz = $this->dispatch('2026-12-11 10:00', Platform::Markaz);
        $this->returnOf($daraz, '2026-12-12 10:00', ReturnCondition::Good);
        $this->returnOf($markaz, '2026-12-12 11:00', ReturnCondition::Damaged);

        $response = $this->get(route('dashboard'))->assertOk();

        /** @var Collection<string, array{dispatches: int, returns: int, damaged: int}> $rows */
        $rows = $response->viewData('platforms')->keyBy(fn (array $row) => $row['platform']->value);

        $counts = fn (string $platform): array => [
            $rows[$platform]['dispatches'],
            $rows[$platform]['returns'],
            $rows[$platform]['damaged'],
        ];

        $this->assertSame([2, 1, 0], $counts('daraz'));
        $this->assertSame([0, 0, 0], $counts('digidukaan'));
        $this->assertSame([1, 1, 1], $counts('markaz'));
        $response->assertViewHas('range', ['dispatches' => 3, 'returns' => 2, 'damaged' => 1]);
    }

    public function test_date_filter_limits_the_platform_table_and_recent_scans(): void
    {
        $this->dispatch('2026-12-02 10:00');
        $inside = $this->dispatch('2026-12-08 10:00');
        $this->dispatch('2026-12-14 10:00');

        $response = $this->get(route('dashboard', ['from' => '2026-12-05', 'to' => '2026-12-10']))->assertOk();

        $response->assertViewHas('range', ['dispatches' => 1, 'returns' => 0, 'damaged' => 0]);
        $this->assertSame([$inside->qr_id], $response->viewData('recentScans')->pluck('qr_id')->all());
    }

    public function test_date_filter_includes_scans_made_late_on_the_last_day(): void
    {
        $this->dispatch('2026-12-10 23:45');

        $this->get(route('dashboard', ['from' => '2026-12-10', 'to' => '2026-12-10']))
            ->assertViewHas('range', ['dispatches' => 1, 'returns' => 0, 'damaged' => 0]);
    }

    public function test_date_filter_defaults_to_the_month_so_far(): void
    {
        $this->dispatch('2026-11-30 10:00');
        $this->dispatch('2026-12-01 00:30');

        $this->get(route('dashboard'))
            ->assertViewHas('range', ['dispatches' => 1, 'returns' => 0, 'damaged' => 0]);
    }

    public function test_rejects_an_end_date_before_the_start_date(): void
    {
        $this->from(route('dashboard'))
            ->get(route('dashboard', ['from' => '2026-12-10', 'to' => '2026-12-01']))
            ->assertSessionHasErrors('to');
    }

    public function test_low_stock_alert_lists_products_at_or_below_their_alert_level_lowest_first(): void
    {
        Product::factory()->withStock(2)->create(['name' => 'Almost Gone', 'low_stock_level' => 5]);
        Product::factory()->withStock(5)->create(['name' => 'At The Limit', 'low_stock_level' => 5]);
        Product::factory()->withStock(0)->create(['name' => 'Sold Out', 'low_stock_level' => 5]);
        Product::factory()->withStock(6)->create(['name' => 'Plenty', 'low_stock_level' => 5]);

        $response = $this->get(route('dashboard'))->assertOk();

        $this->assertSame(
            ['Sold Out', 'Almost Gone', 'At The Limit'],
            $response->viewData('lowStock')->pluck('name')->all(),
        );
        $response->assertSee('Out of stock')->assertSee('Low stock only (3)');
    }

    public function test_no_low_stock_section_when_everything_is_well_stocked(): void
    {
        Product::factory()->withStock(50)->create();

        $this->get(route('dashboard'))->assertOk()->assertDontSee('Low stock only');
    }

    public function test_recent_scans_are_newest_first_and_capped_at_fifteen(): void
    {
        foreach (range(1, 20) as $minute) {
            $this->dispatch(CarbonImmutable::parse('2026-12-15 08:00')->addMinutes($minute)->toDateTimeString());
        }

        $recent = $this->get(route('dashboard'))->viewData('recentScans');

        $this->assertCount(15, $recent);
        $this->assertTrue($recent->first()->scanned_at->gt($recent->last()->scanned_at));
        $this->assertSame('08:20', $recent->first()->scanned_at->format('H:i'));
    }

    public function test_shows_an_empty_state_without_products_or_scans(): void
    {
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('No products yet')
            ->assertSee('No scans in this date range');
    }

    public function test_the_menu_has_five_entries_and_every_other_screen_is_a_tab_inside_them(): void
    {
        $main = ['dashboard', 'products.index', 'returns.create', 'dispatch.create', 'compare.create'];

        $menu = str($this->get(route('dashboard'))->assertOk()->getContent())->between('aria-label="Tabs"', '</nav>');

        $this->assertSame(5, $menu->substrCount('<a href='));

        foreach ($main as $route) {
            $this->assertTrue($menu->contains('href="'.route($route).'"'), $route);
        }

        $this->get(route('products.index'))->assertSee('href="'.route('stock.create').'"', false);
        $this->get(route('returns.create'))->assertSee('href="'.route('returns.index').'"', false)->assertSee('href="'.route('damages.index').'"', false);
        $this->get(route('dispatch.create'))->assertSee('href="'.route('scans.index').'"', false);
    }
}
