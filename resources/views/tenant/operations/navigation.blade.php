<div class="mt-5 border-t border-zinc-800 pt-4">
    <p class="px-4 pb-2 text-[10px] font-bold uppercase tracking-widest text-zinc-500">Operasional Mitra</p>
    @foreach(['profile'=>'Profil Bisnis','index'=>'Pemesanan Masuk','calendar'=>'Kalender Pemesanan','offline'=>'Booking Offline','maintenance'=>'Maintenance'] as $route=>$label)
        <a href="{{ route('tenant.operations.'.$route) }}" class="block rounded-xl px-4 py-3 text-xs font-semibold {{ request()->routeIs('tenant.operations.'.$route) || ($route==='index' && request()->routeIs('tenant.operations.show')) ? 'bg-emerald-500/10 text-emerald-400' : 'text-zinc-400 hover:bg-zinc-800 hover:text-white' }}">{{ $label }}</a>
    @endforeach
    @if(Route::has('support.index'))<a href="{{ route('support.index') }}" class="block rounded-xl px-4 py-3 text-xs font-semibold text-zinc-400 hover:bg-zinc-800">Bantuan / Pengaduan</a>@endif
</div>
@if(\Illuminate\Support\Facades\DB::table('user_tenant_roles')->where('user_id',auth()->id())->where('role','owner')->exists())
<div class="mt-5 border-t border-zinc-800 pt-4">
<p class="px-4 pb-2 text-[10px] font-bold uppercase tracking-widest text-zinc-500">Keuangan Mitra</p>
@foreach(['transactions'=>'Riwayat Transaksi','wallet'=>'Saldo & Pencairan','revenue'=>'Laporan Pendapatan'] as $route=>$label)
<a href="{{ route('tenant.finance.'.$route) }}" class="block rounded-xl px-4 py-3 text-xs font-semibold {{ request()->routeIs('tenant.finance.'.$route) ? 'bg-emerald-500/10 text-emerald-400' : 'text-zinc-400 hover:bg-zinc-800 hover:text-white' }}">{{ $label }}</a>
@endforeach
@if(app()->environment('local','testing') && Route::has('tenant.sandbox-finance.wallet'))<a href="{{ route('tenant.sandbox-finance.wallet') }}" class="block rounded-xl px-4 py-3 text-xs font-semibold text-zinc-400 hover:bg-zinc-800">Saldo Pembayaran Online</a>@endif
@if(Route::has('tenant.commission-dues.index'))<a href="{{ route('tenant.commission-dues.index') }}" class="block rounded-xl px-4 py-3 text-xs font-semibold text-zinc-400 hover:bg-zinc-800">Tagihan Komisi</a>@endif
</div>
@endif
