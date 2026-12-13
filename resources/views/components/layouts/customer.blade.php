<!DOCTYPE html>
<html lang="id" class="scroll-smooth">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Wangisport - Sewa Lapangan Olahraga' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>

<body class="bg-[#0B0F17]/78 text-white font-sans antialiased selection:bg-[#A3E635] selection:text-slate-950 min-h-screen flex flex-col m-0 p-0 overflow-x-hidden w-full">

    <!-- Navbar / Header -->
    <header class="sticky top-0 z-50 bg-slate-900/90 backdrop-blur-md border-b border-slate-800/80 w-full">
        <div class="w-full px-6 sm:px-8 lg:px-16 min-h-20 py-3 flex flex-wrap items-center justify-between gap-3">
            <div class="flex-1 flex items-center justify-start">
                <a href="{{ route('home') }}" class="text-xl font-black tracking-wider text-white">
                    WANGI<span class="text-[#84CC16]">SPORT</span>
                </a>
            </div>

            <nav class="hidden xl:flex items-center justify-center p-1.5 rounded-full bg-slate-900/90 border border-slate-800/90 text-xs lg:text-sm font-semibold text-slate-300 shadow-inner">
                <a href="{{ route('home') }}"
                    class="px-4 py-2 rounded-full transition {{ request()->routeIs('home') ? 'bg-[#84CC16] text-slate-950 font-bold shadow-[0_0_20px_rgba(132,204,22,0.35)]' : 'hover:text-white' }}">
                    Beranda
                </a>

                <a href="{{ route('customer.catalog') }}"
                    class="px-4 py-2 rounded-full transition {{ request()->routeIs('customer.catalog') ? 'bg-[#84CC16] text-slate-950 font-bold shadow-[0_0_20px_rgba(132,204,22,0.35)]' : 'hover:text-white' }}">
                    Sewa Lapangan
                </a>

                <a href="{{ route('customer.orders.index') }}"
                    class="px-4 py-2 rounded-full transition {{ request()->routeIs('customer.orders.index') ? 'bg-[#84CC16] text-slate-950 font-bold shadow-[0_0_20px_rgba(132,204,22,0.35)]' : 'hover:text-white' }}">
                    Pesanan Saya
                </a>

                @if(auth()->user()?->hasRole('customer') && \Illuminate\Support\Facades\Route::has('customer.extra.notifications'))<a class="px-4 py-2 rounded-full transition {{ request()->routeIs('customer.extra.notifications') ? 'bg-[#84CC16] text-slate-950 font-bold shadow-[0_0_20px_rgba(132,204,22,0.35)]' : 'hover:text-white' }}" href="{{ route('customer.extra.notifications') }}">Notifikasi</a>@endif
                <a href="{{ route('support.index') }}"
                    class="px-4 py-2 rounded-full hover:text-white transition">
                    Bantuan
                </a>
            </nav>

            <!-- Akun dan tombol keluar -->
            <div class="flex-1 flex items-center justify-end gap-3">
                @auth
                    @if(auth()->user()->hasRole('customer'))
                        <a href="{{ route('customer.account.show') }}" class="inline-flex items-center gap-2 rounded-full border border-slate-700 px-3 py-2 text-xs font-bold transition hover:border-lime-400 {{ request()->routeIs('customer.account.*') ? 'text-lime-400' : 'text-white' }}">
                            <span class="flex h-7 w-7 items-center justify-center rounded-full bg-lime-400/15 text-lime-400">{{ auth()->user()->initials() }}</span>
                            Profil
                        </a>
                    @endif
                    <form method="POST" action="{{ route('customer.account.logout') }}" class="shrink-0">
                        @csrf
                        <button type="submit" class="rounded-full border border-red-400/40 px-3 py-2 text-xs font-bold text-red-300 transition hover:bg-red-500/15">Logout</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="text-xs font-bold text-white hover:text-lime-400">Masuk</a>
                @endauth
                <a href="{{ route('customer.catalog') }}"
                    class="hidden sm:inline-flex px-5 py-2.5 bg-[#84CC16] hover:bg-[#A3E635] text-slate-950 font-extrabold text-xs sm:text-sm rounded-full transition shadow-[0_0_24px_rgba(132,204,22,0.3)]">
                    Booking Sekarang &rarr;
                </a>
            </div>

        </div>
        <nav class="flex flex-wrap justify-center gap-5 border-t border-slate-800 px-4 py-3 text-xs font-semibold text-slate-300 xl:hidden">
            <a href="{{ route('home') }}">Beranda</a>
            <a href="{{ route('customer.catalog') }}">Sewa Lapangan</a>
            <a href="{{ route('customer.orders.index') }}">Pesanan Saya</a>
            @if(auth()->user()?->hasRole('customer') && \Illuminate\Support\Facades\Route::has('customer.extra.notifications'))<a href="{{ route('customer.extra.notifications') }}">Notifikasi</a>@endif
            <a href="{{ route('support.index') }}">Bantuan</a>
        </nav>
    </header>

    <!-- Konten Utama -->
    <main class="w-full flex-grow">
        {{ $slot }}
    </main>

    <!-- Footer -->
    <footer class="bg-[#0B0F17] border-t border-slate-800/80 py-8 px-6 sm:px-8 lg:px-16 text-slate-500 text-xs sm:text-sm w-full">
        <div class="w-full flex flex-col sm:flex-row items-center justify-between gap-4">
            <p>&copy; {{ date('Y') }} Wangisport Multi-Tenant System. Seluruh hak cipta dilindungi.</p>
            <div class="flex gap-6 text-slate-400">
                <a href="#" class="hover:text-[#A3E635] transition">Kebijakan Privasi</a>
                <a href="#" class="hover:text-[#A3E635] transition">Syarat & Ketentuan</a>
            </div>
        </div>
    </footer>

</body>

</html>
