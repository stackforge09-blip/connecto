<?php

namespace App\Jobs;

use App\Mail\MembershipReminderMail;
use App\Models\MembershipNotification;
use App\Models\Subscription;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendMembershipReminder implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 60;

    public function __construct(public int $notificationId, public int $subscriptionId, public string $type, public int $daysRemaining = 0) {}

    public function handle(): void
    {
        $notification = MembershipNotification::with('user')->find($this->notificationId);
        $subscription = Subscription::with('business.owner')->find($this->subscriptionId);
        if (! $notification || ! $subscription || $notification->status === 'sent') return;
        Mail::to($notification->user?->email)->send(new MembershipReminderMail($subscription, $this->type, $this->daysRemaining));
        $notification->forceFill(['status' => 'sent', 'sent_at' => now(), 'error' => null])->save();
    }

    public function failed(\Throwable $exception): void
    {
        MembershipNotification::whereKey($this->notificationId)->update(['status' => 'failed', 'error' => $exception->getMessage()]);
    }
}
