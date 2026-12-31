<?php

namespace Tests\Feature\Console\Commands;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SetOwnerCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_the_owner_with_a_hashed_password_who_can_then_log_in(): void
    {
        $this->artisan('owner:set', ['--email' => 'owner@example.test', '--password' => 'correct-horse'])
            ->expectsOutputToContain('created')
            ->assertSuccessful();

        $user = User::query()->firstWhere('email', 'owner@example.test');

        $this->assertNotNull($user);
        $this->assertTrue($user->is_admin);
        $this->assertNotSame('correct-horse', $user->password);
        $this->assertTrue(Hash::check('correct-horse', $user->password));

        $this->post(route('login'), ['email' => 'owner@example.test', 'password' => 'correct-horse'])
            ->assertRedirect(route('returns.create'));
    }

    public function test_resets_the_password_when_the_email_already_exists_without_adding_a_second_user(): void
    {
        $user = User::factory()->create(['email' => 'owner@example.test']);

        $this->artisan('owner:set', ['--email' => 'owner@example.test', '--password' => 'brand-new-pass'])
            ->expectsOutputToContain('reset')
            ->assertSuccessful();

        $this->assertSame(1, User::query()->count());
        $this->assertTrue(Hash::check('brand-new-pass', $user->fresh()->password));
    }

    public function test_rejects_a_password_shorter_than_eight_characters(): void
    {
        $this->artisan('owner:set', ['--email' => 'owner@example.test', '--password' => 'short'])
            ->assertFailed();

        $this->assertSame(0, User::query()->count());
    }
}
