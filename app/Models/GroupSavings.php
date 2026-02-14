<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;


class GroupSavings extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $guarded = [
        'id',
        
    ];

    protected function casts(): array
    {
        return [
            'target_amount'            => 'decimal:2',
            'contribution_per_member'  => 'decimal:2',
            'start_date'               => 'date',
            'target_date'              => 'date',
            'is_private'               => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (GroupSavings $savings) {
            $savings->invite_code = strtoupper(Str::random(8));
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function members(): HasMany
    {
        return $this->hasMany(GroupSavingsMember::class);
    }

    public function activeMembers(): HasMany
    {
        return $this->members()->where('status', 'active');
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(SavingsInvitation::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(SavingsTransaction::class, 'group_savings_id');
    }

    public function isFull(): bool
    {
        return $this->activeMembers()->count() >= $this->max_members;
    }
}