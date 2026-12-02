<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Insight extends Model
{
    use HasFactory;

    public const STATUS_BELUM = 'belum';
    public const STATUS_PROSES = 'proses';
    public const STATUS_SUDAH = 'sudah';

    public const STATUSES = [
        self::STATUS_BELUM,
        self::STATUS_PROSES,
        self::STATUS_SUDAH,
    ];

    protected $fillable = [
        'user_id',
        'title',
        'content',
        'source',
        'category',
        'status',
        'is_pinned',
        'practiced_at',
    ];

    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
            'practiced_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function practiceLogs(): HasMany
    {
        return $this->hasMany(PracticeLog::class);
    }
}
