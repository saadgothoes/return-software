<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordRecoveryControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, string>
     */
    private function payload(User $user, string $code): array
    {
        return ['email' => $user->email, 'recovery_code' => $code, 'password' => 'new-secret-1', 'password_confirmation' => 'new-secret-1'];
    }

    public function test_the_recovery_code_sets_a_new_password_once(): void
    {
        $user = User::factory()->create();
        $code = $user->issueRecoveryCode();

        $this->post(route('password.recover.store'), $this->payload($user, strtolower($code)))
            ->assertRedirect(route('login'))
            ->assertSessionHas('recovery');

        $this->assertTrue(Hash::check('new-secret-1', $user->fresh()->password));
        $this->post(route('password.recover.store'), $this->payload($user, $code))->assertSessionHasErrors('recovery_code');
    }

    public function test_a_wrong_or_missing_code_changes_nothing(): void
    {
        $user = User::factory()->create();

        $this->post(route('password.recover.store'), $this->payload($user, 'WRONGCODE1'))->assertSessionHasErrors('recovery_code');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_a_logged_in_user_changes_their_own_password(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $new = ['password' => 'new-secret-1', 'password_confirmation' => 'new-secret-1'];

        $this->put(route('account.password'), ['current_password' => 'wrong', ...$new])->assertSessionHasErrors('current_password');
        $this->put(route('account.password'), ['current_password' => 'password', ...$new])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('new-secret-1', $user->fresh()->password));
    }
}
