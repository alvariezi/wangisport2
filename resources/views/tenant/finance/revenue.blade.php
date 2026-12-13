@extends('layouts.tenant')
@section('title','Laporan Pendapatan')
@section('content')
<div class="space-y-6"><div><p class="text-xs font-bold uppercase tracking-widest text-emerald-400">Keuangan Mitra</p><h1 class="mt-2 text-3xl font-extrabold">Laporan Pendapatan</h1><p class="text-sm text-zinc-400">Booking online lunas tercatat, tanpa refund, berdasarkan tanggal pembayaran terakhir. Tidak sama dengan saldo yang dapat dicairkan.</p></div>
@include('tenant.operations.alerts')
<p class="text-sm text-amber-500">Rekap reguler tidak memasukkan pembayaran Midtrans Sandbox. Lihat modul Keuangan Midtrans untuk hasil uji coba.</p>
@include('tenant.finance.filter')
<div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">@foreach($stats as $label=>$value)<div class="rounded-2xl border border-zinc-800 bg-zinc-900 p-5"><p class="text-sm text-zinc-400">{{ $label }}</p><p class="mt-2 text-xl font-bold text-emerald-400">{{ number_format($value,0,',','.') }}</p></div>@endforeach</div>
<div class="flex flex-wrap gap-2">@foreach(['xlsx'=>'Export Excel','pdf'=>'Export PDF'] as $format=>$label)<a class="rounded-xl bg-emerald-500 px-4 py-2 text-sm font-bold text-zinc-950" href="{{ route('tenant.finance.export',['format'=>$format,'from'=>$from,'to'=>$to]) }}">{{ $label }}</a>@endforeach</div>
<div class="overflow-x-auto rounded-2xl border border-zinc-800 bg-zinc-900"><table class="w-full text-left text-sm"><thead class="bg-zinc-800 text-zinc-400"><tr>@foreach(['Pesanan','Tanggal bermain','Pembayaran terakhir','Kotor (Rp)','Komisi (Rp)','Bersih (Rp)'] as $h)<th class="p-4">{{ $h }}</th>@endforeach</tr></thead><tbody class="divide-y divide-zinc-800">@forelse($rows as $row)<tr><td class="p-4">{{ $row->order_number }}</td><td class="p-4">{{ $row->booking_date }}</td><td class="p-4">{{ $row->last_paid }}</td>@foreach(['subtotal_amount','commission_amount','net_amount'] as $field)<td class="p-4">{{ number_format($row->$field,0,',','.') }}</td>@endforeach</tr>@empty<tr><td colspan="6" class="p-8 text-center text-zinc-400">Belum ada pembayaran lunas yang memenuhi syarat.</td></tr>@endforelse</tbody></table></div>{{ $rows->links() }}</div>
@endsection
