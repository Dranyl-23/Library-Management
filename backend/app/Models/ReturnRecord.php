<?php

namespace App\Models;

use App\Enums\CopyCondition;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReturnRecord extends Model
{
    use HasFactory;

    protected $table = 'returns';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'borrowing_id',
        'processed_by',
        'return_date',
        'condition_on_return',
        'remarks',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'return_date' => 'datetime',
            'condition_on_return' => CopyCondition::class,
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
     * @return BelongsTo<User, $this>
     */
    public function processedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
