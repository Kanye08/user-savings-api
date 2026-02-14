<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class SavingsTransaction extends Model
{
    use HasFactory, HasUuids;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'amount'   => 'decimal:2',
            'metadata' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (SavingsTransaction $transaction) {
            $transaction->reference = 'TXN-' . strtoupper(Str::ulid());
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function personalSavings(): BelongsTo
    {
        return $this->belongsTo(PersonalSavings::class);
    }

    public function groupSavings(): BelongsTo
    {
        return $this->belongsTo(GroupSavings::class);
    }
}