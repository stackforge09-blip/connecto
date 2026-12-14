<?php

namespace App\Models;

use App\Enums\QrCodeType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QrCode extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'code_token',
        'type',
        'target_url',
        'upi_uri',
        'label',
        'svg_path',
        'scan_count',
        'last_scanned_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'type' => QrCodeType::class,
            'scan_count' => 'integer',
            'last_scanned_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOfType(Builder $query, QrCodeType $type): Builder
    {
        return $query->where('type', $type);
    }

    public function recordScan(): void
    {
        $this->increment('scan_count');
        $this->forceFill(['last_scanned_at' => now()])->save();
    }
}
