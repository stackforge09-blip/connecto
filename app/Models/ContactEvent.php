<?php

namespace App\Models;

use App\Enums\ContactEventType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContactEvent extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'business_id', 'user_id', 'type', 'source_url', 'referrer_url',
        'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'created_at',
    ];

    protected function casts(): array
    {
        return ['type' => ContactEventType::class, 'created_at' => 'datetime'];
    }

    public function business(): BelongsTo { return $this->belongsTo(Business::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
