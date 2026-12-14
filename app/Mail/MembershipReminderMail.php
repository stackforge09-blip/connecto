<?php

namespace App\Mail;

use App\Models\Subscription;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class MembershipReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Subscription $subscription, public string $notificationType, public int $daysRemaining = 0) {}

    public function build(): self
    {
        return $this->subject($this->subjectLine())->view('emails.subscription-reminder');
    }

    private function subjectLine(): string
    {
        return match ($this->notificationType) {
            'renewal_15' => 'Your HelpConnect Premium membership renews in 15 days',
            'renewal_7' => 'Your HelpConnect Premium membership renews in 7 days',
            'renewal_1' => 'Your HelpConnect Premium membership renews tomorrow',
            'expired' => 'Your HelpConnect Premium membership has expired',
            'failed_payment' => 'Action needed: your HelpConnect payment needs attention',
            default => 'HelpConnect membership update',
        };
    }
}
