<?php

namespace App\Models;

use App\Enums\BorrowingStatus;
use App\Enums\CopyCondition;
use App\Enums\CopyStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class BookCopy extends Model
{
    use HasFactory;

    protected $table = 'book_copies';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'book_id',
        'accession_number',
        'barcode',
        'condition',
        'status',
        'acquired_at',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'condition' => CopyCondition::class,
            'status' => CopyStatus::class,
            'acquired_at' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Book, $this>
     */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    /**
     * @return HasMany<Borrowing, $this>
     */
    public function borrowings(): HasMany
    {
        return $this->hasMany(Borrowing::class, 'copy_id');
    }

    /**
     * @return HasOne<Borrowing, $this>
     */
    public function activeBorrowing(): HasOne
    {
        return $this->hasOne(Borrowing::class, 'copy_id')
            ->whereIn('status', [BorrowingStatus::Active, BorrowingStatus::Overdue]);
    }

    /**
     * @param  Builder<BookCopy>  $query
     * @return Builder<BookCopy>
     */
    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('status', CopyStatus::Available);
    }

    public function isAvailable(): bool
    {
        return $this->status === CopyStatus::Available;
    }
}
