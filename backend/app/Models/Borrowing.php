<?php

namespace App\Models;

use App\Enums\BorrowingStatus;
use Database\Factories\BorrowingFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Borrowing extends Model
{
    /** @use HasFactory<BorrowingFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'member_id',
        'copy_id',
        'borrowed_by',
        'borrow_date',
        'due_date',
        'status',
        'renewed_count',
        'due_soon_reminded_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'borrow_date' => 'datetime',
            'due_date' => 'datetime',
            'status' => BorrowingStatus::class,
            'renewed_count' => 'integer',
            'due_soon_reminded_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Member, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * @return BelongsTo<BookCopy, $this>
     */
    public function copy(): BelongsTo
    {
        return $this->belongsTo(BookCopy::class, 'copy_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function borrowedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'borrowed_by');
    }

    /**
     * @return HasOne<ReturnRecord, $this>
     */
    public function returnRecord(): HasOne
    {
        return $this->hasOne(ReturnRecord::class, 'borrowing_id');
    }

    /**
     * @return HasMany<Fine, $this>
     */
    public function fines(): HasMany
    {
        return $this->hasMany(Fine::class, 'borrowing_id');
    }

    /**
     * @param  Builder<Borrowing>  $query
     * @return Builder<Borrowing>
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', [BorrowingStatus::Active, BorrowingStatus::Overdue]);
    }
}
