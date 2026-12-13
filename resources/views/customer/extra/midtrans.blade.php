@if($gatewayPayment)
<div class="mt-4 rounded-xl border border-lime-500 bg-lime-50 p-4 space-y-3">
 <div class="flex flex-wrap items-center justify-between gap-2"><h3 class="font-bold text-lg">Pembayaran Online</h3><span class="text-xs text-slate-600">via Midtrans</span></div>
 <div class="flex flex-wrap gap-2 text-xs font-semibold text-slate-700"><span class="rounded-md border bg-white px-3 py-1">QRIS</span><span class="rounded-md border bg-white px-3 py-1">Virtual Account</span><span class="rounded-md border bg-white px-3 py-1">E-Wallet</span></div>
 <p class="text-xs text-amber-800">Mode uji coba · Tidak menggunakan uang sungguhan.</p>
 <p>Status: {{ ['pending'=>'Menunggu pembayaran atau konfirmasi','paid'=>'Pembayaran berhasil','expired'=>'Kedaluwarsa','failed'=>'Pembayaran gagal','refunded'=>'Dana dikembalikan'][$gatewayPayment->status] ?? 'Dalam pemeriksaan' }}</p>
 <p class="text-xs break-all">Referensi: {{ $gatewayPayment->reference }}</p>
 @if($gatewayPayment->status==='pending')
 @if($gatewayPayment->gateway_checkout_url && $order->payment_expires_at && !\App\Support\Booking\BookingLifecycle::overdue($order) && $order->status==='pending')
 <form method="POST" action="{{ route('customer.midtrans.start',$order->order_number) }}">@csrf<button class="w-full rounded-xl bg-[#84CC16] p-3 font-bold">Lanjutkan Pembayaran</button></form>
 @endif
 <form method="POST" action="{{ route('customer.midtrans.sync',$order->order_number) }}">@csrf<button class="w-full rounded-xl border border-emerald-700 p-3 font-bold">Periksa Status Pembayaran</button></form>
 <p class="text-sm">Jika sudah membayar, jangan lakukan pembayaran ulang. Jadwal Anda ditahan selama pembayaran masih diperiksa. Hubungi Bantuan jika status belum berubah.</p>
 @endif
</div>
@elseif(\App\Support\Booking\MidtransGateway::enabled() && $order->status==='pending' && !$order->payment_preference && !$transfer && $order->payment_expires_at && !\App\Support\Booking\BookingLifecycle::overdue($order))
<div class="mt-4 rounded-xl border border-lime-500 bg-lime-50 p-4 space-y-3"><div class="flex flex-wrap items-center justify-between gap-2"><h3 class="font-bold text-lg">Pembayaran Online</h3><span class="text-xs text-slate-600">via Midtrans</span></div>
 <div class="flex flex-wrap gap-2 text-xs font-semibold text-slate-700"><span class="rounded-md border bg-white px-3 py-1">QRIS</span><span class="rounded-md border bg-white px-3 py-1">Virtual Account</span><span class="rounded-md border bg-white px-3 py-1">E-Wallet</span></div>
 <p class="text-xs text-amber-800">Mode uji coba · Tidak menggunakan uang sungguhan.</p><p class="text-sm">Pilih QRIS, Virtual Account, atau dompet digital yang tersedia.</p><form method="POST" action="{{ route('customer.midtrans.start',$order->order_number) }}">@csrf<button class="w-full rounded-xl bg-[#84CC16] p-3 font-bold">Lanjutkan Pembayaran</button></form></div>
@endif
