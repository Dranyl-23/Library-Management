<?php

namespace App\Models;

use App\Enums\FineReason;
use App\Enums\FineStatus;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Fine extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'borrowing_id',
        'member_id',
        'amount',
        'reason',
        'status',
        'assessed_at',
        'assessed_by',
        'waiver_remarks',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'reason' => FineReason::class,
            'status' => FineStatus::class,
            'assessed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Borrowing, $this>
     */
    public function borrowing(): BelongsTo
    {
        return $this->belongsTo(Borrowing::class);
    }

    /**
     * @return BelongsTo<Member, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assessedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assessed_by');
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function totalPaidAmount(): string
    {
        if ($this->relationLoaded('payments')) {
            $paidCents = $this->payments
                ->filter(fn (Payment $payment): bool => $payment->status === PaymentStatus::Completed)
                ->sum(fn (Payment $payment): int => (int) round(((float) $payment->amount) * 100));

            return number_format($paidCents / 100, 2, '.', '');
        }

        $paid = $this->payments()
            ->where('status', PaymentStatus::Completed)
            ->sum('amount');

        return number_format((float) $paid, 2, '.', '');
    }

    public function remainingBalance(): string
    {
        if ($this->status === FineStatus::Waived || $this->status === FineStatus::Paid) {
            return '0.00';
        }

        $amountCents = (int) round(((float) $this->amount) * 100);
        $paidCents = (int) round(((float) $this->totalPaidAmount()) * 100);
        $remainingCents = max(0, $amountCents - $paidCents);

        return number_format($remainingCents / 100, 2, '.', '');
    }
}
