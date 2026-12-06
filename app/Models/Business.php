<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Business extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'vendor_id',
        'name',
        'legal_name',
        'business_type',
        'gst_registration_type',
        'gstin',
        'pan',
        'email',
        'phone',
        'address',
        'state',
        'state_code',
        'pin_code',
        'logo',
        'invoice_prefix',
        'invoice_start_number',
        'invoice_current_number',
        'invoice_number_digits',
        'financial_year_format',
        'settings',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'settings' => 'array',
            'is_active' => 'boolean',
            'invoice_start_number' => 'integer',
            'invoice_current_number' => 'integer',
            'invoice_number_digits' => 'integer',
        ];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    public function bankAccounts(): HasMany
    {
        return $this->hasMany(BusinessBankAccount::class)
            ->orderByDesc('is_primary')
            ->orderBy('id');
    }
}
