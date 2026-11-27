<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'username', 'email', 'password', 'first_name', 'last_name', 'role', 'status', 'last_login'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'string',
            'last_login' => 'datetime',
        ];
    }

    public function enrollmentsProcessed(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'processed_by', 'id');
    }

    public function paymentsRecorded(): HasMany
    {
        return $this->hasMany(Payment::class, 'recorded_by', 'id');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'Admin' && $this->isActive();
    }

    /**
     * Admin and Staff accounts may create, update, and delete school records.
     */
    public function canManageRecords(): bool
    {
        return in_array($this->role, ['Admin', 'Staff'], true) && $this->isActive();
    }

    public function accessLabel(): string
    {
        return match ($this->role) {
            'Admin' => 'Admin · full access',
            'Staff' => 'Staff · manage records',
            default => 'User · view only',
        };
    }

    public function isActive(): bool
    {
        return $this->status === 'Active';
    }

    /**
     * Restrict the query to accounts that can be selected in the account switcher.
     *
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function switchable(Builder $query): void
    {
        $query->where('status', 'Active');
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }
}
