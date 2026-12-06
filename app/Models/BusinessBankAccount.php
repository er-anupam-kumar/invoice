<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessBankAccount extends Model
{
    protected $fillable = [
        'business_id',
        'account_name',
        'account_number',
        'ifsc_code',
        'bank_name',
        'branch_name',
        'is_primary',
    ];

    protected function casts(): array
    {
        return ['is_primary' => 'boolean'];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
