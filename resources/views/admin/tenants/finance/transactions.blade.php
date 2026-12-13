@extends('layouts.tenant')
@section('title','Riwayat Transaksi')
@section('content')
<div class="space-y-6"><div><p class="text-xs font-bold uppercase tracking-widest text-emerald-400">Keuangan Mitra</p><h1 class="mt-2 text-3xl font-extrabold">Riwayat Transaksi</h1><p class="text-sm text-zinc-400">Riwayat per booking berdasarkan tanggal bermain. Nilai sewa bukan saldo digital.</p></div>
@include('tenant.operations.alerts')
@include('tenant.finance.filter')
<div class="overflow-x-auto rounded-2xl border border-zinc-800 bg-zinc-900"><table class="w-full text-left text-sm"><thead class="bg-zinc-800 text-zinc-400"><tr>@foreach(['Pesanan','Tanggal','Sumber','Status booking','Pembayaran','Nilai sewa','Detail'] as $h)<th class="p-4">{{ $h }}</th>@endforeach</tr></thead><tbody class="divide-y divide-zinc-800">@forelse($rows as $row)<tr><td class="p-4">{{ $row->order_number }}</td><td class="p-4">{{ $row->booking_date }}</td><td class="p-4">{{ $row->source }}</td><td class="p-4">{{ $row->status }}</td><td class="p-4">{{ $row->payment_status }}</td><td class="p-4 whitespace-nowrap">Rp {{ number_format($row->subtotal_amount,0,',','.') }}</td><td class="p-4"><a class="text-emerald-400" href="{{ route('tenant.operations.show',$row->id) }}">Lihat →</a></td></tr>@empty<tr><td colspan="7" class="p-8 text-center text-zinc-400">Belum ada transaksi pada periode ini.</td></tr>@endforelse</tbody></table></div>{{ $rows->links() }}</div>
@endsection
