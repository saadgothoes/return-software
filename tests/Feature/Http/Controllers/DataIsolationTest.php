<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Product;
use App\Models\Scan;
use App\Models\StockAddition;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataIsolationTest extends TestCase
{
    use RefreshDatabase;

    private Product $theirs;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->admin()->create();
        $this->actingAs($this->owner);
        $this->theirs = Product::factory()->withStock(10)->create(['name' => 'Secret Mug', 'sku' => 'S-1']);
        Scan::factory()->for($this->theirs)->create(['qr_id' => 'SECRET-1']);

        StockAddition::factory()->for($this->theirs)->create(['note' => 'Secret note']);

        $this->actingAs(User::factory()->create());
    }

    public function test_a_user_sees_none_of_another_users_data(): void
    {
        foreach (['dashboard', 'products.index', 'scans.index', 'dispatch.create', 'stock.create'] as $route) {
            $this->get(route($route))->assertOk()->assertDontSee('Secret Mug')->assertDontSee('SECRET-1')->assertDontSee('Secret note');
        }

        $this->assertStringNotContainsString('SECRET-1', $this->get(route('scans.export'))->streamedContent());
        $this->get(route('products.show', $this->theirs))->assertNotFound();
        $this->get(route('products.edit', $this->theirs))->assertNotFound();
    }

    public function test_a_user_cannot_change_another_users_stock(): void
    {
        $payload = ['product_id' => $this->theirs->id, 'platform' => 'daraz', 'quantity' => 1];

        $this->post(route('dispatch.store'), $payload)->assertSessionHasErrors('product_id');
        $this->post(route('stock.store'), $payload)->assertSessionHasErrors('product_id');
        $this->post(route('returns.store'), [...$payload, 'qr_id' => 'X', 'condition' => 'good'])->assertSessionHasErrors('product_id');

        $this->assertSame(10, (int) Product::query()->withoutGlobalScope('user')->value('stock'));
    }

    public function test_two_users_can_use_the_same_product_name_and_return_id(): void
    {
        $this->post(route('products.store'), ['name' => 'Secret Mug', 'sku' => 'S-1', 'weight_grams' => 100, 'stock' => 5])
            ->assertSessionHasNoErrors();

        $this->post(route('returns.store'), ['qr_id' => 'SECRET-1', 'product_id' => Product::query()->value('id'), 'platform' => 'daraz', 'condition' => 'good'])
            ->assertSessionHasNoErrors();
    }

    public function test_a_login_with_data_is_not_removed(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->delete(route('users.destroy', $this->owner))->assertSessionHas('error');

        $this->assertModelExists($this->owner);
    }
}
