@extends('layouts.tenant')
@section('title','Saldo & Mutasi Pembayaran Online')
@section('content')
<div class="space-y-6">
 <div><p class="text-xs font-bold uppercase tracking-widest text-emerald-400">Keuangan Mitra</p><h1 class="text-3xl font-extrabold mt-2">Saldo & Mutasi Pembayaran Online</h1><p class="text-amber-300 text-sm mt-2">Mode uji coba — saldo ini bukan uang sungguhan dan tidak dapat ditransfer ke bank.</p></div>
 @include('tenant.operations.alerts')
 <a href="{{ route('tenant.finance.wallet') }}" class="text-emerald-400 text-sm">← Saldo & Pencairan reguler</a>
 <div class="grid gap-3 sm:grid-cols-3">
 @foreach(['Saldo tersedia'=>$wallet->available??0,'Saldo tertahan'=>$wallet->held??0,'Pencairan selesai'=>\Illuminate\Support\Facades\DB::table('sandbox_withdrawals')->where('tenant_id', $wallet->tenant_id??0)->where('status','paid')->sum('amount')] as $label=>$amount)
 <div class="rounded-2xl border border-zinc-800 bg-zinc-900 p-5"><p class="text-zinc-400 text-sm">{{ $label }}</p><p class="text-2xl font-bold text-emerald-400 mt-2">Rp {{ number_format($amount,0,',','.') }}</p></div>@endforeach
 </div>
 @if($blocked)<p class="rounded-xl bg-amber-950 text-amber-300 p-4">Pencairan sementara ditahan karena ada transaksi yang perlu diperiksa.</p>@endif
 <div class="rounded-2xl bg-zinc-900 border border-zinc-800 p-5"><h2 class="font-bold text-lg">Ajukan Pencairan</h2><p class="text-sm text-zinc-400 mt-1">Pengajuan akan diperiksa oleh pengelola platform. Pada lingkungan ini tidak ada transfer dana nyata.</p>
 <form method="POST" action="{{ route('tenant.sandbox-finance.withdraw') }}" class="space-y-3 mt-4">@csrf<input type="hidden" name="request_key" value="{{ $key }}">
 <label class="block text-sm">Rekening terverifikasi<select name="bank_account_id" required class="mt-2 block w-full rounded-lg border border-zinc-700 bg-zinc-950 p-3"><option value="">Pilih rekening</option>@foreach($accounts as $a)<option value="{{ $a->id }}">{{ $a->bank_code }} •••• {{ $a->account_last4 }}</option>@endforeach</select></label>
 <label class="block text-sm">Nominal (Rp)<input name="amount" type="number" min="1" max="{{ max(0,min(999999999999,$wallet->available??0)) }}" required class="mt-2 block w-full rounded-lg border border-zinc-700 bg-zinc-950 p-3"></label>
 <button @disabled($blocked||($wallet->available??0)<=0||$accounts->isEmpty()) class="rounded-lg bg-emerald-500 px-4 py-3 font-bold text-zinc-950 disabled:opacity-40">Ajukan Pencairan</button></form></div>
 <h2 class="text-xl font-bold">Riwayat Mutasi Saldo</h2><div class="overflow-x-auto rounded-xl border border-zinc-800 bg-zinc-900"><table class="w-full text-left text-sm"><thead class="bg-zinc-800"><tr>@foreach(['Tanggal','Keterangan','Perubahan tersedia','Perubahan tertahan','Saldo akhir'] as $h)<th class="p-3">{{ $h }}</th>@endforeach</tr></thead><tbody>@forelse($entries as $e)<tr class="border-t border-zinc-800"><td class="p-3">{{ $e->created_at }}</td><td class="p-3">{{ $e->kind }}</td><td class="p-3">{{ $e->available_delta>0?'+':'' }}{{ number_format($e->available_delta,0,',','.') }}</td><td class="p-3">{{ $e->held_delta>0?'+':'' }}{{ number_format($e->held_delta,0,',','.') }}</td><td class="p-3">Rp {{ number_format($e->available_after,0,',','.') }}</td></tr>@empty<tr><td colspan="5" class="p-5">Belum ada mutasi.</td></tr>@endforelse</tbody></table></div>{{ $entries->links() }}
 <h2 class="text-xl font-bold">Riwayat Pencairan</h2><div class="space-y-2">@forelse($withdrawals as $w)<div class="rounded-lg border border-zinc-800 p-4">#{{ $w->id }} · {{ $w->created_at }} · Rp {{ number_format($w->amount,0,',','.') }} · {{ $w->status }}<p class="text-sm text-zinc-400">{{ $w->note }}</p></div>@empty<p class="text-zinc-400">Belum ada pengajuan.</p>@endforelse</div>{{ $withdrawals->links() }}
</div>
@endsection
