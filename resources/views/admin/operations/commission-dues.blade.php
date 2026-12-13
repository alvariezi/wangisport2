<x-layouts.admin title="Tagihan Komisi Tenant">
    <div class="space-y-4">
        <h1 class="text-2xl font-bold">Tagihan Komisi Tenant</h1>
        <p>Transfer pelanggan diterima tenant. Catat setoran komisi hanya setelah uang diterima platform. Tidak mengubah
            saldo digital.</p>@include('admin.operations.alerts') @forelse($rows as $row)
                <div class="rounded-xl border border-zinc-700 p-4 space-y-2"><strong>{{ $row->display_name }} —
                        {{ $row->order_number }}</strong>
                    <p>Rp {{ number_format($row->amount, 0, ',', '.') }} · {{ $row->status }}</p>@if($row->status === 'pending')
                        <form method="POST" action="{{ route('admin.commission-dues.record', $row->id) }}" class="space-y-2">
                            @csrf<label class="block">Referensi setoran<input name="reference" required maxlength="150"
                                    class="block rounded border bg-transparent p-2"></label><label class="block">Nominal<input
                                    name="amount" type="number" min="1" required value="{{ $row->amount }}"
                                    class="block rounded border bg-transparent p-2"></label><label class="block"><input
                                    type="checkbox" name="verified" value="1" required> Setoran sudah masuk rekening
                                platform.</label><button class="rounded bg-indigo-600 px-4 py-2 text-white">Catat setoran</button>
                    </form>@else<p>Referensi: {{ $row->reference ?? '-' }}</p>@endif
            </div>@empty<p>Belum ada tagihan.</p>@endforelse{{ $rows->links() }}
    </div>
</x-layouts.admin>