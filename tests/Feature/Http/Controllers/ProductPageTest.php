<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\Platform;
use App\Models\Product;
use App\Models\Scan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_shows_the_stock_and_courier_totals_and_is_linked_from_the_dashboard(): void
    {
        $this->actingAs(User::factory()->create());
        $product = Product::factory()->withStock(7)->create(['name' => 'Travel Mug']);
        Scan::factory()->for($product)->onPlatform(Platform::Daraz)->create(['qr_id' => null, 'quantity' => 4]);

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Travel Mug')
            ->assertViewHas('couriers', fn ($rows): bool => $rows->sum('dispatched') === 4);

        $this->get(route('dashboard'))->assertSee(route('products.show', $product));
    }
}
