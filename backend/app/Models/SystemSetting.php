<?php

namespace App\Models;

use App\Services\PolicyService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SystemSetting extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::saved(static fn () => PolicyService::flushCache());
        static::deleted(static fn () => PolicyService::flushCache());
    }

    /**
     * @var list<string>
     */
    protected $fillable = [
        'setting_key',
        'setting_value',
        'description',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'setting_value' => 'array',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updatedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
