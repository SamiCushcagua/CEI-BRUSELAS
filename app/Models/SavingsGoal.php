<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SavingsGoal extends Model
{
    protected $fillable = [
        'title',
        'description',
        'target_amount',
        'is_active',
    ];

    protected $casts = [
        'target_amount' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function contributions(): HasMany
    {
        return $this->hasMany(SavingsContribution::class);
    }

    public function totalSaved(): float
    {
        return (float) $this->contributions()->sum('amount');
    }

    public function percentComplete(): float
    {
        $target = (float) $this->target_amount;
        if ($target <= 0) {
            return 0;
        }

        return min(100, round(($this->totalSaved() / $target) * 100, 1));
    }
}
