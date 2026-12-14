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
    <header class="sticky top-0 z-50 bg-[#0B0F17]/95 backdrop-blur-md border-b border-slate-800/80 w-full">
        <div class="max-w-7xl mx-auto px-6 sm:px-8 h-16 flex items-center justify-between gap-6">
            <!-- Kiri: Brand + Link Navigasi Datar -->
            <div class="flex items-center gap-8 min-w-0">
                <a href="{{ route('home') }}" class="text-lg font-black tracking-wider text-white whitespace-nowrap shrink-0">
                    WANGI<span class="text-[#84CC16]">SPORT</span>
                </a>

                <nav class="hidden lg:flex items-center gap-6 text-sm font-medium text-slate-300">
                    <a href="{{ route('home') }}"
                        class="whitespace-nowrap transition {{ request()->routeIs('home') ? 'text-white font-semibold' : 'text-slate-400 hover:text-white' }}">
                        Beranda
                    </a>

                    <a href="{{ route('customer.catalog') }}"
                        class="whitespace-nowrap transition {{ request()->routeIs('customer.catalog') ? 'text-white font-semibold' : 'text-slate-400 hover:text-white' }}">
                        Sewa Lapangan
                    </a>

                    <a href="{{ route('customer.orders.index') }}"
                        class="whitespace-nowrap transition {{ request()->routeIs('customer.orders.index') ? 'text-white font-semibold' : 'text-slate-400 hover:text-white' }}">
                        Pesanan Saya
                    </a>

                    @if(auth()->user()?->hasRole('customer') && \Illuminate\Support\Facades\Route::has('customer.extra.notifications'))
                    <a href="{{ route('customer.extra.notifications') }}"
                        class="whitespace-nowrap transition {{ request()->routeIs('customer.extra.notifications') ? 'text-white font-semibold' : 'text-slate-400 hover:text-white' }}">
                        Notifikasi
                    </a>
                    @endif

                    <a href="{{ route('support.index') }}"
                        class="whitespace-nowrap transition {{ request()->routeIs('support.index') ? 'text-white font-semibold' : 'text-slate-400 hover:text-white' }}">
                        Bantuan
                    </a>
                </nav>
            </div>

            <!-- Kanan: Akun & Tombol Utama -->
            <div class="shrink-0 flex items-center gap-3">
                @auth
                @if(auth()->user()->hasRole('customer'))
                <a href="{{ route('customer.account.show') }}"
                    class="inline-flex items-center gap-2 rounded-lg border border-slate-700/80 bg-slate-900/70 px-3 py-1.5 text-xs font-semibold whitespace-nowrap transition hover:border-slate-500 {{ request()->routeIs('customer.account.*') ? 'text-[#A3E635]' : 'text-slate-200' }}">
                    <span class="flex h-5 w-5 items-center justify-center rounded-full bg-[#84CC16]/15 text-[10px] font-bold text-[#A3E635] shrink-0">
                        {{ auth()->user()->initials() }}
                    </span>
                    <span>Profil</span>
                </a>
                @endif

                <form method="POST" action="{{ route('customer.account.logout') }}" class="shrink-0">
                    @csrf
                    <button type="submit"
                        class="rounded-lg border border-slate-700/80 px-3 py-1.5 text-xs font-semibold text-slate-300 whitespace-nowrap transition hover:border-red-400/50 hover:text-red-300 cursor-pointer">
                        Logout
                    </button>
                </form>
                @else
                <a href="{{ route('login') }}"
                    class="rounded-lg border border-slate-700/80 px-3.5 py-1.5 text-xs font-semibold text-slate-200 whitespace-nowrap transition hover:border-slate-500 hover:text-white">
                    Masuk
                </a>
                @endauth

                <a href="{{ route('customer.catalog') }}"
                    class="hidden sm:inline-flex items-center rounded-lg bg-[#84CC16] hover:bg-[#A3E635] px-4 py-1.5 text-xs font-bold text-slate-950 whitespace-nowrap transition">
                    Booking Sekarang
                </a>
            </div>
        </div>

        <!-- Navigasi Mobile / Tablet -->
        <nav class="flex flex-wrap justify-center gap-5 border-t border-slate-800/80 px-4 py-2.5 text-xs font-medium text-slate-400 lg:hidden">
            <a href="{{ route('home') }}" class="whitespace-nowrap hover:text-white transition">Beranda</a>
            <a href="{{ route('customer.catalog') }}" class="whitespace-nowrap hover:text-white transition">Sewa Lapangan</a>
            <a href="{{ route('customer.orders.index') }}" class="whitespace-nowrap hover:text-white transition">Pesanan Saya</a>
            @if(auth()->user()?->hasRole('customer') && \Illuminate\Support\Facades\Route::has('customer.extra.notifications'))
            <a href="{{ route('customer.extra.notifications') }}" class="whitespace-nowrap hover:text-white transition">Notifikasi</a>
            @endif
            <a href="{{ route('support.index') }}" class="whitespace-nowrap hover:text-white transition">Bantuan</a>
        </nav>
    </header>

    <!-- Konten Utama -->
    <main class="w-full flex-grow">
        {{ $slot }}
    </main>
    
    <!-- Footer -->
    <footer class="bg-[#0B0F17] border-t border-slate-800/80 py-8 px-6 sm:px-8 lg:px-16 text-slate-500 text-xs sm:text-sm w-full">
        <div class="max-w-7xl mx-auto">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-10 pb-10">

                <!-- Kolom 1: Brand & Badge Status (5 kolom di desktop) -->
                <div class="lg:col-span-5 space-y-4">
                    <a href="#" class="inline-block text-xl font-black tracking-wider text-white">
                        WANGI<span class="text-[#A3E635]">SPORT</span>
                    </a>
                    <p class="text-slate-400 text-xs sm:text-sm leading-relaxed max-w-sm">
                        Main kapan saja, booking di mana saja. Platform direktori &amp; reservasi arena olahraga paling simpel dan tepercaya.
                    </p>
                </div>

                <!-- Kolom 2: Navigasi (2 kolom di desktop) -->
                <div class="lg:col-span-2 space-y-4">
                    <h3 class="text-xs font-bold tracking-wider text-slate-300 uppercase">Navigasi</h3>
                    <ul class="space-y-2.5 text-xs sm:text-sm text-slate-400">
                        <li><a href="{{ route('home') }}" class="hover:text-white transition">Beranda</a></li>
                        <li><a href="{{ route('customer.catalog') }}" class="hover:text-white transition">Sewa Lapangan</a></li>
                        <li><a href="{{ route('customer.orders.index') }}" class="hover:text-white transition">Pesanan Saya</a></li>
                    </ul>
                </div>

                <!-- Kolom 3: Layanan (2 kolom di desktop) -->
                <div class="lg:col-span-2 space-y-4">
                    <h3 class="text-xs font-bold tracking-wider text-slate-300 uppercase">Layanan</h3>
                    <ul class="space-y-2.5 text-xs sm:text-sm text-slate-400">
                        <li><a href="{{ route('customer.catalog') }}" class="hover:text-white transition">Sewa Lapangan</a></li>
                        <li><a href="https://wa.me/6282141884139" target="_blank" rel="noopener noreferrer" class="hover:text-white transition">Hubungi Kami</a></li>
                        <li><a href="{{ route('tenant.register') }}" class="hover:text-white transition">Gabung Mitra Venue</a></li>
                    </ul>
                </div>

                <!-- Kolom 4: Kontak (3 kolom di desktop) -->
                <div class="lg:col-span-3 space-y-4">
                    <h3 class="text-xs font-bold tracking-wider text-slate-300 uppercase">Kontak</h3>
                    <ul class="space-y-3 text-xs sm:text-sm text-slate-400">
                        <li class="flex items-center gap-2.5">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-[#84CC16] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                            </svg>
                            <span>082141884139</span>
                        </li>
                        <li class="flex items-center gap-2.5">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-[#84CC16] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                            <span class="break-all">wangisport77@gmail.com</span>
                        </li>
                        <li class="text-xs text-slate-500 leading-relaxed pt-1">
                            Banyuwangi &amp; Sekitarnya, Jawa Timur, Indonesia.
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Baris Bawah: Copyright di kiri, Kebijakan & S&K sejajar di kanan -->
            <div class="border-t border-slate-800/80 pt-6 flex flex-col sm:flex-row items-center justify-between gap-4">
                <p class="whitespace-nowrap">&copy;wangisport2026</p>
                <div class="flex items-center gap-6 text-slate-400">
                    <a href="#" class="hover:text-[#A3E635] transition whitespace-nowrap">Kebijakan Privasi</a>
                    <a href="#" class="hover:text-[#A3E635] transition whitespace-nowrap">Syarat &amp; Ketentuan</a>
                </div>
            </div>
        </div>
    </footer>

</body>

</html>