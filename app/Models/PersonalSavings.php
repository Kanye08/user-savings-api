<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PersonalSavings extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $guarded = ['id']; 

    protected function casts(): array
    {
        return [
            'target_amount'       => 'decimal:2',
            'current_amount'      => 'decimal:2',
            'contribution_amount' => 'decimal:2',
            'start_date'          => 'date',
            'target_date'         => 'date',
            'completed_at'        => 'date',
            'auto_save'           => 'boolean',
        ];
    }

    public function getProgressPercentageAttribute(): float
    {
        if ($this->target_amount <= 0) {
            return 0.0;
        }

        return min(100, round(($this->current_amount / $this->target_amount) * 100, 2));
    }

    public function getIsCompletedAttribute(): bool
    {
        return $this->current_amount >= $this->target_amount;
    }


    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(SavingsTransaction::class, 'personal_savings_id');
    }
}