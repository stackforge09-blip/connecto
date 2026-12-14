@extends('layouts.app')
@section('title', 'Complete premium payment - HelpConnect')
@section('content')
<div class="container py-5" style="max-width: 720px"><div class="card border-0 shadow-sm"><div class="card-body p-4 p-lg-5 text-center"><span class="badge text-bg-warning mb-3">Premium membership</span><h1 class="h3 fw-bold">Unlock your digital storefront</h1><p class="text-muted">One-time annual payment for {{ $payment->business?->name }}.</p><div class="display-5 fw-bold text-primary mb-4">₹{{ number_format(((int) $payment->total_paise) / 100, 0) }} <small class="fs-6 text-muted">/ year</small></div>@if($errors->any())<div class="alert alert-danger text-start">{{ $errors->first() }}</div>@endif<button id="pay-button" class="btn btn-primary btn-lg px-5">Pay securely with Razorpay</button><div id="payment-status" class="small text-muted mt-3">You will complete payment in Razorpay Checkout.</div></div></div></div>
@endsection
@push('scripts')
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
document.getElementById('pay-button').addEventListener('click', async function () {
    const button = this, status = document.getElementById('payment-status'); button.disabled = true; status.textContent = 'Preparing secure checkout…';
    try { const response = await fetch(@json(route('business.payments.order', $payment)), {method:'POST', headers:{'X-CSRF-TOKEN':@json(csrf_token()),'Accept':'application/json'}}); const order = await response.json(); if (!response.ok) throw new Error(order.message || 'Unable to start payment.');
        const checkout = new Razorpay({key:@json(config('razorpay.key_id')), amount:order.amount, currency:order.currency, name:@json(config('app.name')), description:'Premium Annual Membership', order_id:order.id, prefill:{name:@json(auth()->user()->name), email:@json(auth()->user()->email)}, theme:{color:'#073B78'}, handler:function (result) { const form=document.createElement('form'); form.method='POST'; form.action=@json(route('business.payments.verify', $payment)); [['razorpay_order_id',result.razorpay_order_id],['razorpay_payment_id',result.razorpay_payment_id],['razorpay_signature',result.razorpay_signature],['_token',@json(csrf_token())]].forEach(([name,value])=>{const input=document.createElement('input');input.type='hidden';input.name=name;input.value=value;form.appendChild(input)});document.body.appendChild(form);form.submit(); }, modal:{ondismiss:function(){button.disabled=false;status.textContent='Payment window closed. You can try again.';}}}); checkout.open();
    } catch(error) { button.disabled=false; status.textContent=error.message; }
});
</script>
@endpush
