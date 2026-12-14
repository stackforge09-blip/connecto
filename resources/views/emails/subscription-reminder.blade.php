<p>Hello {{ $subscription->business?->owner?->name ?: 'there' }},</p>
@if($notificationType === 'failed_payment')
<p>We could not confirm a recent HelpConnect Premium payment. Please review your membership from the business dashboard.</p>
@elseif($notificationType === 'expired')
<p>Your Premium membership for <strong>{{ $subscription->business?->name }}</strong> has expired. Your catalog data is preserved and can be restored after renewal.</p>
@else
<p>Your Premium membership for <strong>{{ $subscription->business?->name }}</strong> expires in {{ $daysRemaining }} days. Renew before expiry to keep Premium publishing features active.</p>
@endif
<p>This reminder is informational. Payment and entitlement status are determined by HelpConnect's verified payment records.</p>
