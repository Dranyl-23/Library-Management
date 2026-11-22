<?php

namespace App\Models;

use App\Enums\BorrowingStatus;
use App\Enums\FineStatus;
use App\Enums\MembershipStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Member extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'member_number',
        'student_id',
        'first_name',
        'last_name',
        'contact_number',
        'address',
        'course',
        'year_level',
        'membership_status',
        'registered_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'membership_status' => MembershipStatus::class,
            'registered_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Borrowing, $this>
     */
    public function borrowings(): HasMany
    {
        return $this->hasMany(Borrowing::class);
    }

    /**
     * @return HasMany<Borrowing, $this>
     */
    public function activeBorrowings(): HasMany
    {
        return $this->hasMany(Borrowing::class)
            ->whereIn('status', [BorrowingStatus::Active, BorrowingStatus::Overdue]);
    }

    /**
     * @return HasMany<Reservation, $this>
     */
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    /**
     * @return HasMany<Fine, $this>
     */
    public function fines(): HasMany
    {
        return $this->hasMany(Fine::class);
    }

    /**
     * @return HasMany<Fine, $this>
     */
    public function unpaidFines(): HasMany
    {
        return $this->hasMany(Fine::class)
            ->whereIn('status', [FineStatus::Unpaid, FineStatus::PartiallyPaid]);
    }

    /**
     * @param  Builder<Member>  $query
     * @return Builder<Member>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('membership_status', MembershipStatus::Active);
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    public function isActive(): bool
    {
        return $this->membership_status === MembershipStatus::Active;
    }
}
