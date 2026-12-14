<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MembershipNotification extends Model
{
    protected $fillable = ['business_id', 'subscription_id', 'user_id', 'type', 'dedupe_key', 'channel', 'status', 'sent_at', 'error'];
    protected function casts(): array { return ['sent_at' => 'datetime']; }
    public function business(): BelongsTo { return $this->belongsTo(Business::class); }
    public function subscription(): BelongsTo { return $this->belongsTo(Subscription::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
