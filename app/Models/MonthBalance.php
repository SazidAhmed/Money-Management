<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MonthBalance extends Model
{
    use HasFactory;

    protected $fillable = [
        'month_id',
        'account_id',
        'starting_balance',
        'actual_balance',
    ];

    protected function casts(): array
    {
        return [
            'starting_balance' => 'decimal:2',
            'actual_balance' => 'decimal:2',
        ];
    }

    public function month(): BelongsTo
    {
        return $this->belongsTo(Month::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }
}
