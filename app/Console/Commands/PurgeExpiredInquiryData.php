<?php

namespace App\Console\Commands;

use App\Models\ContactEvent;
use App\Models\Inquiry;
use Illuminate\Console\Command;

class PurgeExpiredInquiryData extends Command
{
    protected $signature = 'privacy:purge-inquiry-data';
    protected $description = 'Remove inquiry and contact tracking data beyond the configured retention period';

    public function handle(): int
    {
        $days = max(1, (int) config('helpconnect.privacy.inquiry_retention_days', 365));
        $cutoff = now()->subDays($days);
        $inquiries = Inquiry::where('created_at', '<', $cutoff)->count();
        $events = ContactEvent::where('created_at', '<', $cutoff)->count();
        Inquiry::where('created_at', '<', $cutoff)->delete();
        ContactEvent::where('created_at', '<', $cutoff)->delete();
        $this->info("Purged {$inquiries} inquiries and {$events} contact events older than {$days} days.");
        return self::SUCCESS;
    }
}
