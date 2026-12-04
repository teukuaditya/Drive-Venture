<x-mail::message>
# Update Pesanan

Halo {{ $transaction->customer_name ?? 'Pelanggan' }},

{{ $statusMessage }}

**Order ID:** {{ $transaction->order_id }}  
**Status Pembayaran:** {{ $transaction->paymentStatusLabel() }}  
**Status Pengiriman:** {{ $transaction->shippingStatusLabel() }}  
**Total:** Rp {{ number_format((int) ($transaction->grand_total ?? $transaction->gross_amount), 0, ',', '.') }}

<x-mail::button :url="route('user.order.index')">
Lihat Riwayat Pesanan
</x-mail::button>

Terima kasih,<br>
{{ config('app.name') }}
</x-mail::message>
