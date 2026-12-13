<x-layouts.admin title="Verifikasi Transfer Lama ke Platform">
    <div class="space-y-6">
        <h1 class="text-2xl font-bold">Verifikasi Transfer Lama ke Platform</h1>
        <p class="text-sm text-zinc-500">Khusus pesanan lama tanpa instruksi rekening tenant. Hanya catat transfer yang
            benar-benar sudah diterima rekening platform dan sudah diperiksa di mutasi bank. Bukan simulasi pembayaran.
            Tidak mengirim uang atau menambah saldo tenant.</p><a class="text-indigo-500 text-sm"
            href="{{ url('/admin/transactions') }}">Kembali ke transaksi</a>@if(session('success'))
            <p class="p-3 rounded-lg bg-emerald-100 text-emerald-900">{{ session('success') }}</p>@endif @if($errors->any())
        <p class="p-3 rounded-lg bg-red-100 text-red-900">{{ $errors->first() }}</p>@endif @forelse($rows as $order)
            <form method="POST" action="{{ route('admin.manual-payments.record', $order->order_number) }}"
                class="rounded-xl border border-zinc-300 dark:border-zinc-700 p-5 space-y-3"
                onsubmit="return confirm('Anda sudah memastikan dana benar-benar diterima?')">@csrf<h2 class="font-bold">
                    {{ $order->order_number }}</h2>
                <p>Total tagihan Rp {{ number_format($order->grand_total_amount, 0, ',', '.') }}</p><label
                    class="block text-sm">Referensi transfer<input name="reference" required maxlength="140"
                        class="block w-full border rounded-lg p-2 bg-transparent"></label><label
                    class="block text-sm">Nominal yang diterima (Rp)<input name="amount" type="number" min="1" step="1"
                        required class="block w-full border rounded-lg p-2 bg-transparent"></label><label
                    class="block text-sm"><input type="checkbox" name="verified" value="1" required> Sudah memeriksa mutasi
                    rekening platform dan kecocokan pembayaran dengan pesanan.</label><button
                    class="bg-indigo-600 text-white rounded-lg px-4 py-2">Catat pembayaran lunas</button>
        </form>@empty<p>Belum ada permintaan transfer manual yang dapat diverifikasi.</p>@endforelse{{ $rows->links() }}
    </div>
</x-layouts.admin>