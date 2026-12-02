<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PracticeLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'insight_id',
        'user_id',
        'practiced_date',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'practiced_date' => 'date:Y-m-d',
        ];
    }

    public function insight(): BelongsTo
    {
        return $this->belongsTo(Insight::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

