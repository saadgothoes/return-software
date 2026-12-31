<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'recovery_code'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @var array<string, bool>
     */
    protected $attributes = [
        'is_admin' => false,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'recovery_code' => 'hashed',
        ];
    }

    /**
     * Whether this login owns products or scans, which removing it would orphan.
     */
    public function hasData(): bool
    {
        return Product::query()->withoutGlobalScope('user')->where('user_id', $this->getKey())->exists()
            || Scan::query()->withoutGlobalScope('user')->where('user_id', $this->getKey())->exists();
    }

    /**
     * Replace the recovery code. Only the hash is stored, so the returned
     * value is the one chance to show it.
     */
    public function issueRecoveryCode(): string
    {
        $code = Str::upper(Str::random(10));

        $this->forceFill(['recovery_code' => $code])->save();

        return $code;
    }

    /**
     * Set a new password and sign this user out everywhere else.
     */
    public function changePassword(string $password, ?string $keepSessionId = null): void
    {
        $this->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();

        DB::table('sessions')
            ->where('user_id', $this->getKey())
            ->when($keepSessionId, fn ($query) => $query->where('id', '!=', $keepSessionId))
            ->delete();
    }
}
