
@props(['title' => 'Admin Platform'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="antialiased">

<head>
    @include('partials.head', ['title' => $title])
</head>

<body class="min-h-screen bg-zinc-50 text-zinc-900 antialiased dark:bg-zinc-950 dark:text-zinc-100">

    <div class="flex min-h-screen">

        <!-- SIDEBAR KIRI -->
        <aside class="sticky top-0 flex h-screen w-64 shrink-0 flex-col justify-between overflow-y-auto border-r border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900">

            <div class="space-y-6">

                <!-- LOGO -->
                <div class="flex items-center gap-3 px-2 pt-2">

                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-600 text-base font-black text-white shadow-md shadow-indigo-600/30">
                        W
                    </span>

                    <div>
                        <div class="text-sm font-extrabold tracking-tight text-zinc-900 dark:text-zinc-100">
                            Wangisport
                        </div>

                        <div class="text-[10px] font-semibold uppercase tracking-wider text-zinc-500">
                            Super Admin
                        </div>
                    </div>

                </div>

                <!-- NAVIGASI -->
                <nav class="space-y-1">

                    <!-- PLATFORM -->
                    <div class="mb-2 px-3 text-[10px] font-bold uppercase tracking-wider text-zinc-400">
                        Platform
                    </div>

                    <!-- DASHBOARD -->
                    <a href="{{ route('admin.dashboard') }}"
                        class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-xs font-semibold transition-colors
                        {{ request()->routeIs('admin.dashboard') ? 'bg-indigo-50 text-indigo-600 dark:bg-indigo-950/80 dark:text-indigo-400' : 'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-400 dark:hover:bg-zinc-800/60' }}">

                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                        </svg>

                        Dashboard
                    </a>

                    <!-- PENGAJUAN MITRA -->
                    @php
                        $pendingPartners = \Illuminate\Support\Facades\DB::table('tenants')
                            ->whereNull('deleted_at')
                            ->where('approval_status', 'pending')
                            ->count();
                    @endphp

                    <a href="{{ route('admin.partner-applications.index') }}"
                        class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-xs font-semibold transition-colors
                        {{ request()->routeIs('admin.partner-applications.*') ? 'bg-indigo-50 text-indigo-600 dark:bg-indigo-950/50 dark:text-indigo-400' : 'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-400 dark:hover:bg-zinc-800/60' }}">

                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12l2 2 4-4M5 4h14v16H5z" />
                        </svg>

                        <span class="flex-1">Pengajuan Mitra</span>

                        @if($pendingPartners > 0)
                            <span class="rounded-full bg-amber-100 px-2 py-0.5 text-amber-700">
                                {{ $pendingPartners }}
                            </span>
                        @endif

                    </a>

                    <!-- DAFTAR VENUE -->
                    <a href="{{ route('admin.venues.index') }}"
                        class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-xs font-medium transition-colors
                        {{ request()->routeIs('admin.venues.*') ? 'bg-indigo-50 text-indigo-600 dark:bg-indigo-950/50 dark:text-indigo-400' : 'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-400 dark:hover:bg-zinc-800/60' }}">

                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                        </svg>

                        Daftar Venue
                    </a>

                    <!-- MANAJEMEN OPERATOR -->
                    <a href="{{ route('admin.operators.index') }}"
                        class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-xs font-medium transition-colors
                        {{ request()->routeIs('admin.operators.*') ? 'bg-indigo-50 text-indigo-600 dark:bg-indigo-950/50 dark:text-indigo-400' : 'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-400 dark:hover:bg-zinc-800/60' }}">

                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2m7-10a4 4 0 100-8 4 4 0 000 8zm8 10v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75" />
                        </svg>

                        Manajemen Operator
                    </a>

                    <!-- MENU MASTER ADMIN -->
                    @php
                        $navigationGroups = [

                            'Manajemen Pengguna' => [
                                'customers' => 'Customer',
                            ],

                            'Pemesanan' => [
                                'bookings' => 'Semua Pemesanan',
                            ],

                            'Keuangan' => [
                                'commissions' => 'Pengelolaan Komisi',
                                'transactions' => 'Transaksi Pembayaran',
                                'platform-revenue' => 'Pendapatan Platform',
                                'tenant-revenue' => 'Pendapatan Tenant',
                                'tenant-banks' => 'Verifikasi Rekening',
                                'withdrawals' => 'Pencairan Saldo',
                            ],

                            'Laporan dan Bantuan' => [
                                'reports' => 'Laporan Transaksi',
                                'revenue-chart' => 'Grafik Pendapatan',
                                'complaints' => 'Pengaduan Pengguna',
                            ],

                        ];
                    @endphp

                    @foreach($navigationGroups as $group => $links)

                        <!-- JUDUL KELOMPOK MENU -->
                        <div class="mb-2 px-3 pt-4 text-[10px] font-bold uppercase tracking-wider text-zinc-400">
                            {{ $group }}
                        </div>

                        @foreach($links as $path => $label)

                            @php
                                $active = request()->is('admin/'.$path)
                                    || request()->is('admin/'.$path.'/*');
                            @endphp

                            <a href="{{ url('/admin/'.$path) }}"
                                class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-xs font-medium transition-colors
                                {{ $active
                                    ? 'bg-indigo-50 text-indigo-600 dark:bg-indigo-950/80 dark:text-indigo-400'
                                    : 'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-400 dark:hover:bg-zinc-800/60' }}">

                                @switch($path)

                                    @case('customers')
                                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8m13 10v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75" />
                                        </svg>
                                        @break

                                    @case('bookings')
                                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M8 7V3m8 4V3M3 10h18M5 5h14a2 2 0 012 2v13a1 1 0 01-1 1H4a1 1 0 01-1-1V7a2 2 0 012-2z" />
                                        </svg>
                                        @break

                                    @case('commissions')
                                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M19 5L5 19" />
                                            <circle cx="7" cy="7" r="3" stroke-width="2" />
                                            <circle cx="17" cy="17" r="3" stroke-width="2" />
                                        </svg>
                                        @break

                                    @case('transactions')
                                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <rect x="3" y="5" width="18" height="14" rx="2" stroke-width="2" />
                                            <path stroke-linecap="round" stroke-width="2"
                                                d="M3 10h18M7 15h3" />
                                        </svg>
                                        @break

                                    @case('platform-revenue')
                                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M3 17l6-6 4 4 8-8m-6 0h6v6" />
                                        </svg>
                                        @break

                                    @case('tenant-revenue')
                                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M20 8V6H5a2 2 0 000 4h16v10H5a2 2 0 01-2-2V8m18 5h-5a2 2 0 000 4h5" />
                                        </svg>
                                        @break

                                    @case('tenant-banks')
                                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M3 10h18M3 10l9-7 9 7M5 10v9m5-9v9m4-9v9m5-9v9M3 21h18" />
                                        </svg>
                                        @break

                                    @case('withdrawals')
                                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <rect x="3" y="6" width="18" height="12" rx="2" stroke-width="2" />
                                            <circle cx="12" cy="12" r="2" stroke-width="2" />
                                            <path stroke-linecap="round" stroke-width="2"
                                                d="M7 12h.01M17 12h.01" />
                                        </svg>
                                        @break

                                    @case('reports')
                                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8zm0 0v6h6M8 13h8M8 17h8" />
                                        </svg>
                                        @break

                                    @case('revenue-chart')
                                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M4 19V5m0 14h16M8 16v-4m5 4V8m5 8V6" />
                                        </svg>
                                        @break

                                    @case('complaints')
                                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8z" />
                                        </svg>
                                        @break

                                    @default
                                        <span class="h-2 w-2 rounded-full bg-current"></span>

                                @endswitch

                                <span>{{ $label }}</span>

                            </a>

                        @endforeach

                    @endforeach

                    <!-- PINTASAN VENUE -->
                    <div class="mb-2 px-3 pt-4 text-[10px] font-bold uppercase tracking-wider text-zinc-400">
                        Akses Cepat
                    </div>

                    <!-- TAMBAH VENUE -->
                    <a href="{{ route('admin.venues.create') }}"
                        class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-xs font-medium transition-colors
                        {{ request()->routeIs('admin.venues.create') ? 'bg-indigo-50 text-indigo-600 dark:bg-indigo-950/50 dark:text-indigo-400' : 'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-400 dark:hover:bg-zinc-800/60' }}">

                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 4v16m8-8H4" />
                        </svg>

                        Tambah Venue
                    </a>

                    <!-- STATISTIK VENUE -->
                    <a href="{{ route('admin.dashboard') }}#grafik-venue"
                        class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-xs font-medium transition-colors text-zinc-600 hover:bg-zinc-100 dark:text-zinc-400 dark:hover:bg-zinc-800/60">

                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 19V5m0 14h16M8 16v-4m5 4V8m5 8V6" />
                        </svg>

                        Statistik Venue
                    </a>

                </nav>

            </div>

            <!-- PROFIL DAN LOGOUT -->
            <div class="mt-6 border-t border-zinc-200/80 pt-3 dark:border-zinc-800">

                <!-- INFORMASI PENGGUNA -->
                <div class="flex items-center gap-3 px-2 py-2">

                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-xs font-bold text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300">

                        {{ strtoupper(substr(auth()->user()?->name ?? 'SA', 0, 2)) }}

                    </div>

                    <div class="min-w-0 flex-1">

                        <div class="truncate text-xs font-bold text-zinc-900 dark:text-zinc-100">
                            {{ auth()->user()?->name ?? 'Super Admin' }}
                        </div>

                        <div class="truncate text-[10px] text-zinc-500">
                            {{ auth()->user()?->email ?? 'admin@wangisport.test' }}
                        </div>

                    </div>

                </div>

                <!-- TOMBOL LOGOUT -->
                <form method="POST"
                    action="{{ route('logout') }}"
                    data-logout-confirm
                    class="mt-2">

                    @csrf

                    <button type="submit"
                        class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-xs font-semibold text-red-600 transition-colors hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-950/40">

                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>

                        <span>Logout</span>

                    </button>

                </form>

            </div>

        </aside>

        <!-- KONTEN UTAMA -->
        <div class="flex min-w-0 flex-1 flex-col">

            <!-- HEADER -->
            <header class="sticky top-0 z-10 border-b border-zinc-200/80 bg-white/80 px-6 py-3.5 backdrop-blur dark:border-zinc-800 dark:bg-zinc-900/80">

                <div class="flex items-center justify-between">

                    <h2 class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
                        {{ $title }}
                    </h2>

                </div>

            </header>

            <!-- SLOT KONTEN -->
            <main class="flex-1 p-6 sm:p-8">

                {{ $slot }}

            </main>

        </div>

    </div>

    @fluxScripts

    @include('partials.logout-modal')

</body>

</html>
