<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Daftar Akun Customer — WANGISPORT') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
 <body 
 class="flex min-h-dvh flex-col justify-between bg-[#051708] bg-[radial-gradient(circle_at_top_center,rgba(155,225,20,0.12),transparent_60%),linear-gradient(to_right,rgba(163,230,53,0.07)_1px,transparent_1px),linear-gradient(to_bottom,rgba(163,230,53,0.07)_1px,transparent_1px)] bg-[length:100%_100%,44px_44px,44px_44px] text-white antialiased selection:bg-[#9be114] selection:text-zinc-950">
</head>
<body class="hero-wangisport flex min-h-dvh flex-col justify-between text-white antialiased selection:bg-[#9be114] selection:text-zinc-950">

    {{-- NAVBAR ATAS --}}
    <nav class="mx-auto flex w-full max-w-6xl items-center justify-between px-5 py-5 sm:px-8">
        <a href="{{ url('/') }}" wire:navigate class="inline-flex items-center gap-2.5">
            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#9be114] text-base font-black text-zinc-950 shadow-[0_0_20px_rgba(155,225,20,0.4)]">
                W
            </span>
            <span class="text-lg font-extrabold tracking-wide text-white">
                WANGI<span class="text-[#9be114]">SPORT</span>
            </span>
        </a>

        <div class="flex items-center gap-4 text-xs font-medium text-zinc-300 sm:gap-6">
            <a href="{{ url('/') }}" wire:navigate class="transition hover:text-[#9be114]">Beranda</a>
            <a href="{{ route('login') }}" wire:navigate class="rounded-full border border-lime-400/30 bg-lime-950/50 px-4 py-1.5 font-semibold text-[#9be114] transition hover:border-[#9be114]">
                Masuk
            </a>
        </div>
    </nav>

    {{-- KONTEN TENGAH & KARTU FORM REGISTER --}}
    <main class="mx-auto w-full max-w-6xl px-5 pt-4 pb-12 sm:px-8 sm:pt-6 sm:pb-16">
        <div class="mx-auto max-w-2xl text-center">
            <div class="mb-4 inline-flex items-center gap-2 rounded-full border border-lime-400/30 bg-lime-950/65 px-3.5 py-1 text-[11px] font-bold tracking-wider text-lime-300 uppercase">
                <span class="w-2 h-2 rounded-full bg-[#84CC16] animate-pulse"></span>
                Platform Reservasi Olahraga
            </div>

            <h1 class="text-3xl leading-tight font-extrabold tracking-tight text-white sm:text-5xl">
                Daftar Akun Customer <span class="block text-[#9be114] sm:inline">Wangisport</span>
            </h1>
            <p class="mx-auto mt-3 max-w-xl text-sm leading-relaxed text-zinc-300 sm:text-base">
                Buat akun Wangisport untuk cek jadwal lapangan real-time dan booking lebih cepat tanpa antre.
            </p>
        </div>

        <div class="mx-auto mt-8 w-full max-w-md rounded-2xl border border-lime-400/25 bg-[#0c140e]/95 p-6 text-white shadow-[0_20px_60px_rgba(0,0,0,0.5)] sm:p-8">
            <div class="mb-6">
                <h2 class="text-xl font-bold text-white">Daftar Sekarang</h2>
                <p class="mt-1 text-xs text-zinc-300">
                    Lengkapi data di bawah ini untuk mulai memesan lapangan olahraga.
                </p>
            </div>

            @if (session('status'))
                <div class="mb-4 rounded-xl border border-lime-400/35 bg-lime-950/60 px-4 py-2.5 text-center text-xs text-lime-300">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-4 rounded-xl border border-red-500/45 bg-red-950/50 px-4 py-3 text-xs text-red-200">
                    <ul class="list-disc space-y-1 pl-4">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('register.store') }}" class="space-y-4" x-data="{ showPass: false, showConfirm: false }">
                @csrf

                <div>
                    <label for="name" class="mb-1.5 block text-xs font-semibold text-zinc-200">
                        {{ __('Nama Lengkap') }}
                    </label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        value="{{ old('name') }}"
                        required
                        autofocus
                        autocomplete="name"
                        placeholder="{{ __('Masukkan nama lengkap Anda') }}"
                        class="w-full rounded-xl border border-zinc-700/80 bg-[#151d17] px-4 py-3 text-base text-white placeholder-zinc-400 transition focus:border-[#9be114] focus:ring-2 focus:ring-[#9be114]/25 focus:outline-none sm:text-sm"
                    >
                </div>

                <div>
                    <label for="email" class="mb-1.5 block text-xs font-semibold text-zinc-200">
                        {{ __('Alamat Email') }}
                    </label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        required
                        autocomplete="email"
                        placeholder="nama@email.com"
                        class="w-full rounded-xl border border-zinc-700/80 bg-[#151d17] px-4 py-3 text-base text-white placeholder-zinc-400 transition focus:border-[#9be114] focus:ring-2 focus:ring-[#9be114]/25 focus:outline-none sm:text-sm"
                    >
                </div>

                {{-- Password (di atas) --}}
                <div>
                    <label for="password" class="mb-1.5 block text-xs font-semibold text-zinc-200">
                        {{ __('Password') }}
                    </label>
                    <div class="relative">
                        <input
                            id="password"
                            name="password"
                            :type="showPass ? 'text' : 'password'"
                            required
                            autocomplete="new-password"
                            placeholder="{{ __('Masukkan Password') }}"
                            class="w-full rounded-xl border border-zinc-700/80 bg-[#151d17] py-3 pr-14 pl-4 text-base text-white placeholder-zinc-400 transition focus:border-[#9be114] focus:ring-2 focus:ring-[#9be114]/25 focus:outline-none sm:text-sm"
                        >
                        <button
                            type="button"
                            @click="showPass = !showPass"
                            class="absolute inset-y-0 right-3 flex cursor-pointer items-center text-xs font-semibold text-zinc-300 hover:text-[#9be114]"
                        >
                            <span x-text="showPass ? 'Tutup' : 'Lihat'"></span>
                        </button>
                    </div>
                </div>

                {{-- Konfirmasi Password (di bawahnya) --}}
                <div>
                    <label for="password_confirmation" class="mb-1.5 block text-xs font-semibold text-zinc-200">
                        {{ __('Konfirmasi Password') }}
                    </label>
                    <div class="relative">
                        <input
                            id="password_confirmation"
                            name="password_confirmation"
                            :type="showConfirm ? 'text' : 'password'"
                            required
                            autocomplete="new-password"
                            placeholder="{{ __('Ulangi password') }}"
                            class="w-full rounded-xl border border-zinc-700/80 bg-[#151d17] py-3 pr-14 pl-4 text-base text-white placeholder-zinc-400 transition focus:border-[#9be114] focus:ring-2 focus:ring-[#9be114]/25 focus:outline-none sm:text-sm"
                        >
                        <button
                            type="button"
                            @click="showConfirm = !showConfirm"
                            class="absolute inset-y-0 right-3 flex cursor-pointer items-center text-xs font-semibold text-zinc-300 hover:text-[#9be114]"
                        >
                            <span x-text="showConfirm ? 'Tutup' : 'Lihat'"></span>
                        </button>
                    </div>
                </div>

                <button
                    type="submit"
                    data-test="register-user-button"
                    class="mt-2 flex w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-[#9be114] px-5 py-3.5 text-sm font-extrabold text-zinc-950 shadow-[0_0_24px_rgba(155,225,20,0.3)] transition hover:bg-lime-300 active:scale-[0.99]"
                >
                    <span>{{ __('Daftar Akun Customer') }}</span>
                    <span>&rarr;</span>
                </button>
            </form>

            <div class="mt-5 text-center text-xs text-zinc-300">
                <span>{{ __('Sudah punya akun?') }}</span>
                <a href="{{ route('login') }}" wire:navigate class="ml-1 font-bold text-[#9be114] hover:underline">
                    {{ __('Masuk di sini') }}
                </a>
            </div>
        </div>
    </main>

    <footer class="border-t border-lime-500/10 py-4 text-center text-[11px] text-zinc-400">
        &copy; {{ date('Y') }} WANGISPORT. Seluruh hak cipta dilindungi.
    </footer>

</body>
</html>