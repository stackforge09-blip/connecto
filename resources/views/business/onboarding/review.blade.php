@extends('layouts.app')
@section('title', 'Review your listing - HelpConnect')
@section('content')
<div class="container py-5" style="max-width: 960px"><span class="badge text-bg-primary mb-2">Final review</span><h1 class="h2 fw-bold">Review before submission</h1><p class="text-muted">Your listing will be checked before it becomes visible in search.</p>
@if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
<div class="card border-0 shadow-sm mb-4"><div class="card-body p-4"><h2 class="h5 fw-bold">{{ $data['name'] ?? 'Business listing' }}</h2><p>{{ $data['description'] ?? '' }}</p><dl class="row mb-0"><dt class="col-sm-4">Phone</dt><dd class="col-sm-8">{{ $data['primary_phone'] ?? '—' }}</dd><dt class="col-sm-4">Address</dt><dd class="col-sm-8">{{ $data['address_line_1'] ?? '—' }}, {{ $data['pincode'] ?? '' }}</dd><dt class="col-sm-4">Membership</dt><dd class="col-sm-8">{{ $onboarding->membershipPlan?->name ?? ($data['plan_code'] ?? '—') }}</dd></dl></div></div>
@if($onboarding->duplicate_signals)<div class="alert alert-warning"><strong>Possible duplicate signals detected.</strong> This submission will receive a manual review. We never merge businesses automatically.</div>@endif
@if($onboarding->status->value === 'pending_verification')<div class="alert alert-info">Status: pending verification. Premium payment, if selected, is also pending and paid features remain locked until payment is verified.</div>@elseif($onboarding->isEditable())<div class="d-flex gap-2"><a href="{{ route('business.onboarding.step', [$onboarding, 1]) }}" class="btn btn-outline-secondary">Edit details</a><form method="POST" action="{{ route('business.onboarding.submit', $onboarding) }}">@csrf<button class="btn btn-primary">Submit for verification <span aria-hidden="true">→</span></button></form></div>@endif
@if($onboarding->status->value === 'pending_verification')
    @php($pendingPayment = $onboarding->business?->subscriptions?->flatMap->payments?->firstWhere('status.value', 'pending'))
    @if($pendingPayment)<a class="btn btn-warning" href="{{ route('business.payments.checkout', $pendingPayment) }}">Complete premium payment</a>@endif
@endif
</div>
@endsection
