<?php

namespace App\Console\Commands;

use App\Jobs\SendMembershipReminder;
use App\Models\MembershipNotification;
use App\Models\Payment;
use App\Models\Subscription;
use Illuminate\Console\Command;

class SendSubscriptionNotifications extends Command
{
    protected $signature = 'subscriptions:notify';
    protected $description = 'Send deduplicated membership reminders and apply authoritative expiry';

    public function handle(): int
    {
        if (! config('helpconnect.notifications.email_enabled', true)) return self::SUCCESS;

        Subscription::query()->with(['business.owner', 'membershipPlan'])->where('status', 'active')->whereNotNull('ends_at')->chunkById(100, function ($subscriptions) {
            foreach ($subscriptions as $subscription) {
                if ($subscription->ends_at->isPast()) {
                    $subscription->forceFill(['status' => 'expired', 'active_business_id' => null])->save();
                    $this->queueNotification($subscription, 'expired');
                    continue;
                }
                $days = now()->startOfDay()->diffInDays($subscription->ends_at->startOfDay());
                if (in_array($days, [15, 7, 1], true)) $this->queueNotification($subscription, 'renewal_'.$days, $days);
            }
        });

        Payment::query()->with(['subscription.business.owner'])->where('status', 'failed')->where('created_at', '>=', now()->subDays(7))->chunkById(100, function ($payments) {
            foreach ($payments as $payment) if ($payment->subscription) $this->queueNotification($payment->subscription, 'failed_payment');
        });

        return self::SUCCESS;
    }

    private function queueNotification(Subscription $subscription, string $type, int $days = 0): void
    {
        $owner = $subscription->business?->owner;
        if (! $owner?->email) return;
        $key = $subscription->id.':'.$type.':'.now()->format('Y');
        $notification = MembershipNotification::firstOrCreate([
            'dedupe_key' => $key,
        ], [
            'business_id' => $subscription->business_id, 'subscription_id' => $subscription->id, 'user_id' => $owner->id,
            'type' => $type, 'channel' => 'mail', 'status' => 'queued',
        ]);
        if ($notification->wasRecentlyCreated) SendMembershipReminder::dispatch($notification->id, $subscription->id, $type, $days);
    }
}
