<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GroupSavingsMember extends Model
{
    use HasFactory, HasUuids;

    protected $guarded = [
        'id',
    ];

    protected function casts(): array
    {
        return [
            'total_contributed' => 'decimal:2',
            'joined_at'         => 'datetime',
        ];
    }

    public function groupSavings(): BelongsTo
    {
        return $this->belongsTo(GroupSavings::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isGroupAdmin(): bool
    {
        return $this->role === 'admin';
    }
}