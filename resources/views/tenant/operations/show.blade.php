@extends('layouts.tenant')
@section('title', 'Detail Pemesanan')
@section('content')
@php($customer = json_decode($booking->customer_snapshot ?? '{}', true) ?: [])
<div class="space-y-6"><a href="{{ route('tenant.operations.index') }}" class="text-sm text-emerald-400">← Kembali ke
        pemesanan</a>
    <h1 class="text-3xl font-extrabold">{{ $booking->order_number }}</h1>
    @include('tenant.operations.alerts')
    <div class="grid gap-4 md:grid-cols-2">
        <section class="space-y-2 rounded-2xl border border-zinc-800 bg-zinc-900 p-5">
            <h2 class="font-bold text-emerald-400">Informasi pelanggan</h2>
            <p>Nama: {{ $customer['name'] ?? '-' }}</p>
            <p>Email: {{ $customer['email'] ?? '-' }}</p>
            <p>Telepon: {{ $customer['phone'] ?? '-' }}</p>
            <p>Sumber: {{ $booking->source }}</p>
        </section>
        <section class="space-y-2 rounded-2xl border border-zinc-800 bg-zinc-900 p-5">
            <h2 class="font-bold text-emerald-400">Informasi booking</h2>
            <p>Tanggal: {{ $booking->booking_date }}</p>
            <p>Status booking: {{ $booking->status }}</p>
            <p>Status pesanan: {{ $booking->order_status }}</p>
            <p class="text-xs text-zinc-400">Status booking tidak membuktikan pembayaran lunas.</p>
            @if($booking->cancellation_reason)
            <p>Alasan pembatalan: {{ $booking->cancellation_reason }}</p>@endif
        </section>
    </div>
    <div class="rounded-2xl border border-zinc-800 bg-zinc-900 p-5">
        <h2 class="mb-4 font-bold">Rincian lapangan</h2>@foreach($items as $i)
            <div class="flex flex-wrap justify-between gap-2 border-b border-zinc-800 py-3">
                <span>{{ $i->court_name_snapshot }} •
                    {{ substr($i->start_time_snapshot, 0, 5) }}–{{ substr($i->end_time_snapshot, 0, 5) }}</span><span>Rp
        {{ number_format($i->price_snapshot, 0, ',', '.') }}</span></div>@endforeach<p
            class="mt-4 text-right text-xl font-bold">Total Rp {{ number_format($booking->subtotal_amount, 0, ',', '.') }}
        </p>
    </div>
    <div class="space-y-4 rounded-2xl border border-zinc-800 bg-zinc-900 p-5">
        <h2 class="font-bold">Kelola status pemesanan</h2>
        <p class="text-sm text-zinc-400">Konfirmasi bukan pembayaran. Booking yang memiliki transaksi pembayaran tidak
            dapat dibatalkan di sini. Penyelesaian hanya setelah jam bermain berakhir.</p>
        <p>Metode pembayaran: {{ $booking->payment_preference ?? 'Belum dipilih' }}</p>
        @if($directTransfer && $canVerify && in_array($booking->status, ['pending', 'confirmed'], true))
            <form method="POST" action="{{ route('tenant.direct-payment.record', $booking->id) }}"
                class="space-y-3 rounded-xl border border-emerald-700 p-4">@csrf
                <h3 class="font-bold text-emerald-400">Verifikasi Transfer Tenant</h3>
                <p>Rekening tujuan: {{ $directTransfer['bank'] }} •••• {{ substr($directTransfer['number'], -4) }} —
                    {{ $directTransfer['holder'] }}</p>
                <p>Pastikan uang benar-benar masuk ke rekening tersebut sebelum menyimpan.</p>
                <label class="block">Referensi transfer<input name="reference" required maxlength="140"
                        class="block w-full rounded-lg border border-zinc-700 bg-zinc-950 p-2"></label>
                <label class="block">Nominal diterima (Rp)<input name="amount" required type="number" min="1" step="1"
                        value="{{ (int) $booking->grand_total_amount }}"
                        class="block w-full rounded-lg border border-zinc-700 bg-zinc-950 p-2"></label>
                <label class="block"><input type="checkbox" name="verified" value="1" required> Mutasi rekening sudah
                    diperiksa dan cocok dengan pesanan.</label><button
                    class="rounded-lg bg-emerald-500 px-4 py-2 font-bold text-zinc-950">Catat Pembayaran Lunas</button>
            </form>
        @elseif($booking->payment_preference === 'manual_transfer' && !$directTransfer)
            <p class="text-amber-400">Transfer lama tanpa instruksi rekening tenant: hubungi Master Admin untuk
        rekonsiliasi. Jangan meminta transfer ulang.</p>@endif
        @if($booking->status === 'pending' && ($booking->source === 'offline' || $booking->payment_preference === 'pay_at_venue'))
            <form method="POST" action="{{ route('tenant.operations.status', $booking->id) }}">@csrf @method('PATCH')<button
                    name="action" value="confirm"
                    class="rounded-lg bg-emerald-500 px-4 py-2 font-bold text-zinc-950">Konfirmasi Booking</button></form>
        @endif
        @if(in_array($booking->status, ['confirmed', 'paid'], true))
            <form method="POST" action="{{ route('tenant.operations.status', $booking->id) }}">@csrf @method('PATCH')<button
                    name="action" value="complete"
        class="rounded-lg bg-emerald-500 px-4 py-2 font-bold text-zinc-950">Tandai Selesai</button></form>@endif
        @if(in_array($booking->status, ['pending', 'confirmed'], true))
            <form method="POST" action="{{ route('tenant.operations.status', $booking->id) }}"
                class="flex flex-wrap items-end gap-3">@csrf @method('PATCH')<label class="flex-1 text-sm">Alasan
                    pembatalan<input name="reason" required maxlength="255"
                        class="mt-1 block w-full rounded-lg border border-zinc-700 bg-zinc-950 p-2"></label><button
                    name="action" value="cancel"
                    class="rounded-lg border border-red-800 px-4 py-2 font-bold text-red-400">Batalkan Booking</button>
        </form>@endif
    </div>
</div>
@endsection