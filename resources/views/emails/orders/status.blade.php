<x-mail::message>
# Order Update

Hello {{ $transaction->customer_name ?? 'Customer' }},

{{ $statusMessage }}

**Order ID:** {{ $transaction->order_id }}  
**Status Payment:** {{ $transaction->paymentStatusLabel() }}  
**Status Shipping:** {{ $transaction->shippingStatusLabel() }}  
**Total:** Rp {{ number_format((int) ($transaction->grand_total ?? $transaction->gross_amount), 0, ',', '.') }}

<x-mail::button :url="route('user.order.index')">
View Order History
</x-mail::button>

Terima kasih,<br>
{{ config('app.name') }}
</x-mail::message>
