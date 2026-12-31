<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_creates_a_user_who_is_not_an_admin_and_sees_the_recovery_code(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->post(route('users.store'), ['name' => 'Ali', 'email' => '2233', 'password' => 'secret-123'])
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('recovery');

        $user = User::query()->firstWhere('email', '2233');

        $this->assertFalse($user->is_admin);
        $this->assertTrue(Hash::check('secret-123', $user->password));
        $this->get(route('users.index'))->assertOk()->assertSee('2233');
    }

    public function test_a_normal_user_cannot_use_the_admin_panel(): void
    {
        $other = User::factory()->create();
        $this->actingAs(User::factory()->create());

        $this->get(route('users.index'))->assertForbidden();
        $this->post(route('users.store'), [])->assertForbidden();
        $this->put(route('users.password', $other), ['password' => 'secret-123'])->assertForbidden();
        $this->delete(route('users.destroy', $other))->assertForbidden();
    }

    public function test_admin_resets_a_password_and_removes_users_but_not_themselves(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();
        $this->actingAs($admin);

        $this->put(route('users.password', $user), ['password' => 'new-secret-1'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('new-secret-1', $user->fresh()->password));

        $this->delete(route('users.destroy', $user));
        $this->delete(route('users.destroy', $admin))->assertSessionHas('error');

        $this->assertModelMissing($user);
        $this->assertModelExists($admin);
    }
}
