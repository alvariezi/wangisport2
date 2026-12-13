@extends('layouts.tenant')
@section('title','Tagihan Komisi')
@section('content')
<div class="space-y-4"><h1 class="text-2xl font-bold">Tagihan Komisi Wangisport</h1><p>Komisi dari transfer langsung pelanggan. Hubungi Master Admin untuk instruksi setoran resmi.</p><p class="text-xl text-emerald-400">Belum disetor: Rp {{ number_format($due,0,',','.') }}</p>@forelse($rows as $row)<div class="rounded-xl border border-zinc-800 bg-zinc-900 p-4"><strong>{{ $row->order_number }}</strong><p>Rp {{ number_format($row->amount,0,',','.') }} · {{ $row->status }}</p><p>Referensi setoran: {{ $row->reference ?? '-' }}</p></div>@empty<p>Belum ada tagihan.</p>@endforelse{{ $rows->links() }}</div>
@endsection
