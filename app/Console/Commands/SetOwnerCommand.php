<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('owner:set {--name= : Display name} {--email= : Login email} {--password= : Login password (prompted when omitted)} {--first-only : Do nothing when any login already exists}')]
#[Description('Create the owner login, or reset its password when the email already exists')]
class SetOwnerCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $isFirstOnly = (bool) $this->option('first-only');

        if ($isFirstOnly && User::query()->exists()) {
            return self::SUCCESS;
        }

        $email = $this->option('email') ?? text('Login email', required: true);
        $name = $this->option('name') ?? 'Owner';
        $password = $this->option('password') ?? password('Password (at least 8 characters)', required: true);

        /* The first login of a fresh server takes whatever the host's settings say. */
        if (! $isFirstOnly && strlen($password) < 8) {
            $this->components->error('The password must be at least 8 characters.');

            return self::FAILURE;
        }

        $user = User::query()->firstWhere('email', $email);

        if ($user === null) {
            User::create(['name' => $name, 'email' => $email, 'password' => $password])
                ->forceFill(['is_admin' => true])
                ->save();
            $this->components->info("Owner {$email} created. You can log in now.");

            return self::SUCCESS;
        }

        $user->forceFill(['password' => $password, 'is_admin' => true])->save();
        $this->components->info("Password for {$email} was reset.");

        return self::SUCCESS;
    }
}
