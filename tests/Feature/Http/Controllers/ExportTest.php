<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\Platform;
use App\Enums\ReturnCondition;
use App\Models\Product;
use App\Models\Scan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function rows(TestResponse $response): array
    {
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $response->streamedContent());

        return array_map(fn (string $line) => str_getcsv($line, ',', '"', ''), array_filter(explode("\n", $content)));
    }

    public function test_scan_export_downloads_a_csv_with_every_dispatch_and_return(): void
    {
        $product = Product::factory()->create(['name' => 'Travel Mug', 'sku' => 'MUG-1']);
        $dispatch = Scan::factory()->for($product)->onPlatform(Platform::Daraz)
            ->at(CarbonImmutable::parse('2026-12-10 09:15'))->create(['qr_id' => 'DZ-1']);
        Scan::factory()->returnOf($dispatch, ReturnCondition::Damaged)
            ->at(CarbonImmutable::parse('2026-12-11 14:00'))->create(['note' => 'Box torn']);

        $response = $this->get(route('scans.export'))->assertOk();

        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment; filename=scans-', $response->headers->get('Content-Disposition'));
        $this->assertSame([
            ['Date', 'Time', 'Type', 'Condition', 'QR ID', 'Product', 'SKU', 'Platform', 'Note', 'Quantity'],
            ['2026-12-11', '14:00', 'Return', 'Damaged', 'DZ-1', 'Travel Mug', 'MUG-1', 'Daraz', 'Box torn', '1'],
            ['2026-12-10', '09:15', 'Dispatch', '', 'DZ-1', 'Travel Mug', 'MUG-1', 'Daraz', '', '1'],
        ], $this->rows($response));
    }

    public function test_scan_export_uses_the_same_filters_as_the_list(): void
    {
        $dispatch = Scan::factory()->onPlatform(Platform::Markaz)->create(['qr_id' => 'MK-1']);
        Scan::factory()->returnOf($dispatch)->create();
        Scan::factory()->onPlatform(Platform::Daraz)->create(['qr_id' => 'DZ-1']);

        $rows = $this->rows($this->get(route('scans.export', ['type' => 'dispatch', 'platform' => 'markaz'])));

        $this->assertCount(2, $rows);
        $this->assertSame(['Dispatch', 'MK-1'], [$rows[1][2], $rows[1][4]]);
    }

    public function test_cells_that_look_like_formulas_are_neutralised(): void
    {
        Scan::factory()->create(['qr_id' => '=HYPERLINK("http://evil")', 'note' => '+cmd']);

        $row = $this->rows($this->get(route('scans.export')))[1];

        $this->assertSame("'=HYPERLINK(\"http://evil\")", $row[4]);
        $this->assertSame("'+cmd", $row[8]);
    }

    public function test_damage_export_lists_only_damaged_returns(): void
    {
        $good = Scan::factory()->create(['qr_id' => 'GOOD-1']);
        Scan::factory()->returnOf($good)->create();
        $bad = Scan::factory()->onPlatform(Platform::DigiDukaan)->create(['qr_id' => 'BAD-1']);
        Scan::factory()->returnOf($bad, ReturnCondition::Damaged)->create(['note' => 'Cracked']);

        $rows = $this->rows($this->get(route('damages.export'))->assertOk());

        $this->assertSame(['Date', 'Time', 'QR ID', 'Product', 'SKU', 'Platform', 'Note'], $rows[0]);
        $this->assertCount(2, $rows);
        $this->assertSame(['BAD-1', 'DigiDukaan', 'Cracked'], [$rows[1][2], $rows[1][5], $rows[1][6]]);
    }

    public function test_product_export_lists_stock_and_low_stock_flag(): void
    {
        Product::factory()->withStock(2)->create(['name' => 'Low One', 'low_stock_level' => 5]);
        Product::factory()->withStock(40)->create(['name' => 'Plenty', 'low_stock_level' => 5]);

        $rows = $this->rows($this->get(route('products.export'))->assertOk());

        $this->assertSame('Stock', $rows[0][5]);
        $this->assertSame(['Low One', '2', 'Yes'], [$rows[1][0], $rows[1][5], $rows[1][7]]);
        $this->assertSame(['Plenty', '40', 'No'], [$rows[2][0], $rows[2][5], $rows[2][7]]);
    }

    public function test_exports_require_login(): void
    {
        auth()->logout();

        foreach (['scans.export', 'damages.export', 'products.export'] as $route) {
            $this->get(route($route))->assertRedirect(route('login'));
        }
    }
}
