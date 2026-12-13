<x-layouts.customer title="Pesanan Saya - Wangisport">
    <section class="bg-[#0B2416] px-6 py-10 sm:px-8 lg:px-16"><div class="mx-auto max-w-7xl"><p class="text-xs font-bold uppercase tracking-widest text-lime-300">Wangisport / Customer</p><h1 class="mt-2 text-3xl font-black uppercase">Pesanan Saya</h1><p class="mt-2 text-sm text-slate-300">Pantau seluruh pemesanan lapangan Anda.</p></div></section>
    <section class="min-h-[60vh] bg-[#F8FAFC] px-6 py-10 text-slate-900 sm:px-8 lg:px-16"><div class="mx-auto max-w-5xl space-y-4">
        @forelse($orders as $order)
            <article class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><div><p class="text-xs font-bold text-emerald-700">{{ $order->order_number }}</p><h2 class="mt-1 text-lg font-black">{{ $order->venue_name }}</h2><p class="text-xs text-slate-500">{{ $order->placed_at }}</p></div><div><span class="rounded-full bg-lime-100 px-3 py-1 text-xs font-bold text-lime-800">{{ $order->status === 'pending' ? 'Menunggu' : ucfirst($order->status) }}</span><p class="mt-2 font-black">Rp {{ number_format($order->grand_total_amount,0,',','.') }}</p></div><a href="{{ route('customer.orders.show',$order->order_number) }}" class="rounded-xl bg-slate-900 px-5 py-3 text-sm font-bold text-white hover:bg-emerald-800">Lihat Detail &rarr;</a></article>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center"><h2 class="text-xl font-black">Belum ada pesanan</h2><p class="mt-2 text-sm text-slate-500">Temukan lapangan favorit dan mulai bermain.</p><a href="{{ route('customer.catalog') }}" class="mt-5 inline-block rounded-xl bg-[#84CC16] px-5 py-3 text-sm font-bold">Cari Lapangan</a></div>
        @endforelse
        {{ $orders->links() }}
    </div></section>
</x-layouts.customer>
