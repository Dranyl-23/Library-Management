<?php

namespace App\Models;

use App\Enums\RoleSlug;
use App\Enums\UserStatus;
use App\Notifications\ResetPasswordNotification;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'role_id',
        'name',
        'email',
        'status',
        'preferences',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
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
            'status' => UserStatus::class,
            'preferences' => 'array',
        ];
    }

    /**
     * Normalized user preferences merged with safe defaults.
     *
     * @return array<string, mixed>
     */
    public function resolvedPreferences(): array
    {
        $defaults = [
            'email_due_soon' => true,
            'email_reservations' => true,
            'email_purchase_requests' => true,
            'email_staff_alerts' => true,
            'desk_table_density' => 'comfortable',
            'desk_auto_focus_scanner' => true,
            'desk_auto_print_receipt' => false,
        ];

        $stored = is_array($this->preferences) ? $this->preferences : [];

        return array_merge($defaults, array_intersect_key($stored, $defaults));
    }

    /**
     * Check whether the user has opted into an optional transactional email category.
     */
    public function wantsEmailNotification(string $preferenceKey): bool
    {
        $prefs = $this->resolvedPreferences();

        return (bool) ($prefs[$preferenceKey] ?? true);
    }

    /**
     * @return BelongsTo<Role, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * @return HasOne<Member, $this>
     */
    public function member(): HasOne
    {
        return $this->hasOne(Member::class);
    }

    /**
     * @return HasMany<Borrowing, $this>
     */
    public function processedBorrowings(): HasMany
    {
        return $this->hasMany(Borrowing::class, 'borrowed_by');
    }

    /**
     * @return HasMany<ReturnRecord, $this>
     */
    public function processedReturns(): HasMany
    {
        return $this->hasMany(ReturnRecord::class, 'processed_by');
    }

    /**
     * @return HasMany<Fine, $this>
     */
    public function assessedFines(): HasMany
    {
        return $this->hasMany(Fine::class, 'assessed_by');
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function receivedPayments(): HasMany
    {
        return $this->hasMany(Payment::class, 'received_by');
    }

    /**
     * @return HasMany<AuditLog, $this>
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'actor_user_id');
    }

    /**
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', UserStatus::Active);
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::Active;
    }

    public function hasRole(RoleSlug|string $role): bool
    {
        $this->loadMissing('role');
        $slug = $role instanceof RoleSlug ? $role->value : $role;

        return $this->role?->slug === $slug;
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(RoleSlug::Admin);
    }

    public function isLibrarian(): bool
    {
        return $this->hasRole(RoleSlug::Librarian);
    }

    public function isMember(): bool
    {
        return $this->hasRole(RoleSlug::Member);
    }

    public function isStaff(): bool
    {
        return $this->isAdmin() || $this->isLibrarian();
    }

    public function hasPermission(string $permissionSlug): bool
    {
        $this->loadMissing('role.permissions');

        if ($this->isAdmin()) {
            return true;
        }

        if (! $this->role) {
            return false;
        }

        return $this->role->permissions->contains('slug', $permissionSlug);
    }

    /**
     * @param  list<string>  $permissionSlugs
     */
    public function hasAnyPermission(array $permissionSlugs): bool
    {
        foreach ($permissionSlugs as $slug) {
            if ($this->hasPermission($slug)) {
                return true;
            }
        }

        return false;
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }
}
