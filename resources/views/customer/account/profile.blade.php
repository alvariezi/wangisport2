<x-layouts.customer title="Profil Saya - Wangisport">
    <section class="bg-[#0B2416] px-6 py-12 sm:py-16">
        <div class="mx-auto max-w-6xl">
            <p class="text-xs font-black uppercase tracking-widest text-lime-400">Wangisport / Akun pelanggan</p>
            <h1 class="mt-3 text-3xl font-black text-white sm:text-4xl">Profil Saya</h1>
            <p class="mt-2 text-sm text-slate-300">Kelola informasi akun dan akses pemesanan Anda.</p>
        </div>
    </section>
    <section class="min-h-[60vh] bg-slate-50 px-6 py-10 text-slate-900">
        <div class="mx-auto grid max-w-6xl gap-6 lg:grid-cols-3">
            <aside class="space-y-4">
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="flex h-20 w-20 items-center justify-center rounded-2xl bg-lime-100 text-3xl font-black text-lime-800">{{ $user->initials() }}</div>
                    <h2 class="mt-4 break-words text-xl font-black">{{ $user->name }}</h2>
                    <p class="mt-1 break-all text-sm text-slate-500">{{ $user->email }}</p>
                    <span class="mt-4 inline-block rounded-full bg-lime-100 px-3 py-1 text-xs font-bold text-lime-800">Customer aktif</span>
                    <p class="mt-4 text-xs text-slate-500">Bergabung: {{ $user->created_at?->format('d/m/Y') ?? '-' }}</p>
                </div>
                <div class="space-y-2 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <a class="block rounded-xl bg-lime-100 px-4 py-3 text-sm font-bold text-lime-900" href="{{ route('customer.account.show') }}">Profil Saya</a>
                    <a class="block rounded-xl px-4 py-3 text-sm font-semibold hover:bg-slate-100" href="{{ route('customer.orders.index') }}">Pesanan Saya</a>
                    @if(\Illuminate\Support\Facades\Route::has('customer.extra.notifications'))
                        <a class="block rounded-xl px-4 py-3 text-sm font-semibold hover:bg-slate-100" href="{{ route('customer.extra.notifications') }}">Notifikasi</a>
                    @endif
                    <a class="block rounded-xl px-4 py-3 text-sm font-semibold hover:bg-slate-100" href="{{ route('customer.catalog') }}">Sewa Lapangan</a>
                    <form method="POST" action="{{ route('customer.account.logout') }}">
                        @csrf
                        <button type="submit" class="w-full rounded-xl bg-red-50 px-4 py-3 text-left text-sm font-bold text-red-700 hover:bg-red-100">Keluar / Ganti Akun</button>
                    </form>
                </div>
            </aside>
            <div class="space-y-6 lg:col-span-2">
                <div class="grid grid-cols-2 gap-4">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Total pesanan</p><p class="mt-2 text-3xl font-black text-lime-800">{{ $totalOrders }}</p></div>
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Pesanan selesai</p><p class="mt-2 text-3xl font-black text-lime-800">{{ $completedOrders }}</p></div>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                    <h2 class="text-xl font-black">Informasi pribadi</h2>
                    <p class="mt-1 text-sm text-slate-500">Perbarui nama yang digunakan pada akun Anda.</p>
                    @if(session('profile_status'))
                        <p role="status" class="mt-4 rounded-xl bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('profile_status') }}</p>
                    @endif
                    <form method="POST" action="{{ route('customer.account.update') }}" class="mt-6 space-y-5">
                        @csrf
                        @method('PATCH')
                        <div>
                            <label for="name" class="mb-2 block text-sm font-bold">Nama lengkap</label>
                            <input id="name" name="name" required maxlength="255" autocomplete="name" value="{{ old('name', $user->name) }}" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm focus:border-lime-500 focus:ring-lime-500">
                            @error('name')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="email" class="mb-2 block text-sm font-bold">Alamat email</label>
                            <input id="email" readonly value="{{ $user->email }}" class="w-full rounded-xl border border-slate-200 bg-slate-100 px-4 py-3 text-sm text-slate-600">
                            <p class="mt-1 text-xs text-slate-500">Email tidak dapat diubah melalui formulir ini.</p>
                        </div>
                        <button type="submit" class="rounded-xl bg-[#84CC16] px-6 py-3 text-sm font-black text-slate-950 hover:bg-[#A3E635]">Simpan Perubahan</button>
                    </form>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h2 class="text-lg font-black">Ganti akun</h2>
                    <p class="mt-2 text-sm text-slate-500">Keluar dari akun customer untuk masuk dengan akun Master Admin, Tenant, atau customer lain.</p>
                    <form class="mt-4" method="POST" action="{{ route('customer.account.logout') }}">
                        @csrf
                        <button type="submit" class="rounded-xl border border-red-200 px-5 py-3 text-sm font-bold text-red-700 hover:bg-red-50">Logout dan kembali ke Login</button>
                    </form>
                </div>
            </div>
        </div>
    </section>
</x-layouts.customer>
