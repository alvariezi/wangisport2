@extends('layouts.tenant')
@section('title','Profil Bisnis')
@section('content')
<div class="mx-auto max-w-3xl space-y-6"><div><p class="text-xs font-bold uppercase tracking-widest text-emerald-400">Operasional Mitra</p><h1 class="mt-2 text-3xl font-extrabold">Profil Bisnis</h1><p class="text-sm text-zinc-400">Perbarui informasi usaha Anda. Perubahan venue induk, komisi dan status tetap dikelola Master Admin.</p></div>
@include('tenant.operations.alerts')
<form method="POST" action="{{ route('tenant.operations.profile.update') }}" class="space-y-5 rounded-2xl border border-zinc-800 bg-zinc-900 p-6">@csrf @method('PUT')
<p class="text-sm text-zinc-400">Venue induk: {{ $tenant->venue?->name ?? '-' }}</p>
@foreach(['display_name'=>'Nama bisnis','business_phone'=>'Telepon bisnis','business_address'=>'Alamat bisnis'] as $field=>$label)
<label class="block text-sm font-semibold">{{ $label }}<input name="{{ $field }}" value="{{ old($field,$tenant->{$field}) }}" @required($field==='display_name') class="mt-2 block w-full rounded-xl border border-zinc-700 bg-zinc-950 p-3 text-white"></label>
@endforeach
<label class="block text-sm font-semibold">Deskripsi bisnis<textarea name="business_description" rows="5" maxlength="2000" class="mt-2 block w-full rounded-xl border border-zinc-700 bg-zinc-950 p-3 text-white">{{ old('business_description',$tenant->business_description) }}</textarea></label>
<p class="text-xs text-zinc-400">Hanya pemilik (owner) yang dapat menyimpan perubahan profil.</p><button class="rounded-xl bg-emerald-500 px-5 py-3 text-sm font-bold text-zinc-950">Simpan Profil</button></form></div>
@endsection
