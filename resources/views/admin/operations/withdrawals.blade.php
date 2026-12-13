<x-layouts.admin title="Pencairan Saldo">
<div class="space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div><h1 class="text-2xl font-bold">Pencairan Saldo</h1><p class="mt-1 text-sm text-zinc-500">Kelola pengajuan pencairan pendapatan mitra, persetujuan, dan penyelesaian pembayaran.</p></div>
        <a href="{{ route('admin.tenant-banks.index') }}" class="rounded-lg border border-zinc-300 px-4 py-2 text-sm font-semibold dark:border-zinc-700">Verifikasi Rekening</a>
    </div>
    @include('admin.operations.alerts')
    @if($testing)<p class="rounded-xl border border-amber-500/30 px-4 py-3 text-xs text-amber-600 dark:text-amber-300">Lingkungan pengujian aktif. Pengajuan Sandbox tidak melibatkan transfer dana nyata.</p>@endif
    <div class="grid gap-4 sm:grid-cols-3">
        @foreach(['pending'=>'Menunggu Persetujuan','approved'=>'Disetujui','paid'=>'Total Pencairan Selesai'] as $k=>$label)
            <div class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                <p class="text-sm text-zinc-500">{{ $label }}</p>
                <p class="mt-2 text-2xl font-bold text-indigo-500">{{ $k==='paid' ? 'Rp '.number_format($regularStats[$k],0,',','.') : $regularStats[$k] }}</p>
                <p class="text-xs text-zinc-500">Dana reguler</p>
                @if($testing)<p class="mt-3 border-t border-zinc-200 pt-2 text-sm dark:border-zinc-800">{{ $k==='paid' ? 'Rp '.number_format($testStats[$k],0,',','.') : $testStats[$k] }} <span class="text-xs text-zinc-500">· Sandbox</span></p>@endif
            </div>
        @endforeach
    </div>
 <div class="rounded-2xl border border-zinc-200 bg-white p-5 dark:bg-zinc-900 dark:border-zinc-800"><h2 class="font-bold">Buat Pengajuan Pencairan</h2><p class="my-2 text-sm text-zinc-500">Catat pengajuan dana reguler atas permintaan mitra. Dana dikirim melalui bank setelah persetujuan.</p><form method="POST" action="{{ route('admin.withdrawals.store') }}" class="flex flex-wrap gap-2">@csrf<input type="hidden" name="idempotency_key" value="{{ $key }}"><select name="bank_account_id" required class="rounded-lg border border-zinc-300 bg-transparent p-2 text-sm dark:border-zinc-700"><option value="">Pilih rekening</option>@foreach($accounts as $a)<option value="{{ $a->id }}">{{ $a->display_name }} — {{ $a->bank_code }} •••• {{ $a->account_last4 }} (Rp {{ number_format($a->available_amount,0,',','.') }})</option>@endforeach</select><input type="number" min="1" max="999999999999" name="amount" required placeholder="Nominal rupiah" class="rounded-lg border border-zinc-300 bg-transparent p-2 text-sm dark:border-zinc-700"><button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white" @disabled($accounts->isEmpty())>Buat Pengajuan</button></form></div>
    <div class="flex flex-wrap items-center justify-between gap-3"><h2 class="text-lg font-bold">Daftar Pengajuan Pencairan</h2>
    <form method="GET" class="flex flex-wrap items-center gap-2">
        @if($testing)<select name="source" aria-label="Sumber dana" class="rounded-lg border border-zinc-300 bg-transparent p-2 text-sm dark:border-zinc-700">@foreach(['all'=>'Semua sumber','regular'=>'Dana reguler','sandbox'=>'Sandbox'] as $value=>$label)<option value="{{ $value }}" @selected($source===$value)>{{ $label }}</option>@endforeach</select>@endif
        <select name="status" aria-label="Status" class="rounded-lg border border-zinc-300 bg-transparent p-2 text-sm dark:border-zinc-700">@foreach([''=>'Semua status','pending'=>'Menunggu Persetujuan','approved'=>'Disetujui','rejected'=>'Ditolak','paid'=>'Selesai'] as $value=>$label)<option value="{{ $value }}" @selected(request('status','')===$value)>{{ $label }}</option>@endforeach</select>
        <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Terapkan Filter</button><a href="{{ url()->current() }}" class="text-sm text-indigo-500">Reset</a>
    </form></div>
    <div class="overflow-x-auto rounded-2xl border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900">
    <table class="w-full text-left text-sm"><thead class="bg-zinc-50 text-xs uppercase text-zinc-500 dark:bg-zinc-950"><tr>@foreach(['Mitra / Pengajuan','Rekening Tujuan','Nominal','Status','Tindakan'] as $heading)<th class="p-4">{{ $heading }}</th>@endforeach</tr></thead>
    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
    @forelse($rows as $row)
        @php
            $isTest = $row->source === 'sandbox';
            $bank = $isTest ? ['bank_code'=>$row->bank_code,'account_last4'=>$row->account_last4,'account_holder'=>$row->account_holder] : (json_decode($row->transfer_snapshot,true) ?: []);
            $actionRoute = $isTest ? 'admin.sandbox-finance.review' : 'admin.withdrawals.review';
            $labels = ['pending'=>'Menunggu Persetujuan','approved'=>'Disetujui','rejected'=>'Ditolak','paid'=>'Selesai'];
            $colors = ['pending'=>'text-amber-500','approved'=>'text-indigo-500','rejected'=>'text-red-500','paid'=>'text-emerald-500'];
        @endphp
        <tr><td class="p-4 align-top"><p class="font-semibold">{{ $row->display_name }}</p><p class="text-xs text-zinc-500">#{{ $row->id }} · {{ $row->created_at }}</p><p class="mt-1 text-xs {{ $isTest ? 'text-amber-500' : 'text-zinc-500' }}">{{ $isTest ? 'Sandbox' : 'Dana reguler' }}</p></td>
        <td class="p-4 align-top"><p>{{ $bank['bank_code']??'-' }} •••• {{ $bank['account_last4']??'-' }}</p><p class="text-xs text-zinc-500">{{ $bank['account_holder']??'-' }}</p></td>
        <td class="p-4 align-top font-semibold">Rp {{ number_format($row->amount,0,',','.') }}</td><td class="p-4 align-top font-semibold {{ $colors[$row->status]??'text-zinc-500' }}">{{ $labels[$row->status]??$row->status }}</td>
        <td class="p-4 align-top min-w-48 space-y-2">
        @if($row->status==='pending')
            <form method="POST" action="{{ route($actionRoute,$row->id) }}" onsubmit="return confirm('Setujui pengajuan ini?')">@csrf<button name="action" value="approve" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Setujui</button></form>
        @endif
        @if($row->status==='pending' || ($isTest && $row->status==='approved'))
            <form method="POST" action="{{ route($actionRoute,$row->id) }}" class="space-y-2">@csrf<input type="hidden" name="action" value="reject"><input name="{{ $isTest ? 'note' : 'reason' }}" required maxlength="500" placeholder="Alasan penolakan" class="w-full rounded-lg border border-zinc-300 bg-transparent p-2 text-sm dark:border-zinc-700"><button class="rounded-lg border border-red-500 px-3 py-2 text-red-500">Tolak</button></form>
        @endif
        @if($row->status==='approved')
            <form method="POST" action="{{ route($actionRoute,$row->id) }}" class="space-y-2" onsubmit="return confirm('{{ $isTest ? 'Selesaikan pengajuan Sandbox tanpa transfer dana?' : 'Pastikan transfer bank sungguhan telah berhasil.' }}')">@csrf<input type="hidden" name="action" value="paid">
            @unless($isTest)<input name="reference" required maxlength="150" placeholder="Referensi transfer bank" class="w-full rounded-lg border border-zinc-300 bg-transparent p-2 text-sm dark:border-zinc-700">@endunless
            <button class="rounded-lg bg-indigo-600 px-3 py-2 text-sm font-semibold text-white">{{ $isTest ? 'Selesaikan Pencairan' : 'Catat Transfer Berhasil' }}</button></form>
        @endif
        <p class="text-xs text-zinc-500">{{ $row->note ?? $row->rejection_reason ?? $row->transfer_reference ?? '' }}</p><p class="text-xs text-zinc-500">{{ $row->reviewer ?? '' }}</p></td></tr>
    @empty<tr><td colspan="5" class="p-12 text-center text-zinc-500">Belum ada pengajuan pencairan yang sesuai.</td></tr>@endforelse
    </tbody></table><div class="p-4">{{ $rows->links() }}</div></div>
</div></x-layouts.admin>
