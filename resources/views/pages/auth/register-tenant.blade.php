<x-layouts::auth.split :title="'Daftar Mitra Wangisport'">
    <div class="mb-7 space-y-3">
        <span class="inline-flex rounded-full border border-lime-400/20 bg-lime-400/10 px-3 py-1 text-xs font-bold tracking-widest text-lime-400">WANGISPORT PARTNER</span>
        <h1 class="text-3xl font-extrabold text-white">Daftar Akun Tenant</h1>
        <p class="text-sm leading-6 text-zinc-400">Daftarkan venue dan bisnis olahraga Anda. Tim admin akan meninjau pendaftaran sebelum akun diaktifkan.</p>
    </div>
    <form method="POST" action="{{ route('tenant.register.store') }}" class="space-y-4">
        @csrf
        @foreach ([['01 — Informasi Pemilik', [['name','Nama lengkap','text','Nama pemilik'],['email','Alamat email','email','nama@email.com'],['phone','Nomor telepon','tel','+628123456789']]], ['02 — Informasi Mitra', [['venue_name','Nama venue','text','Nama tempat olahraga'],['tenant_name','Nama tenant','text','Nama unit usaha']]], ['03 — Keamanan Akun', [['password','Password','password','Minimal 8 karakter'],['password_confirmation','Konfirmasi password','password','Ulangi password']]]] as [$section, $fields])
            <h2 class="border-t border-white/10 pt-4 text-xs font-bold tracking-wide text-lime-400">{{ $section }}</h2>
            @foreach ($fields as [$name, $label, $type, $placeholder])
                <div class="space-y-2">
                    <label for="{{ $name }}" class="block text-sm font-semibold text-zinc-200">{{ $label }}</label>
                    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ $type === 'password' ? '' : old($name) }}" placeholder="{{ $placeholder }}" required class="block w-full rounded-xl border border-zinc-700 bg-zinc-900/90 px-4 py-3 text-sm text-white outline-none placeholder:text-zinc-600 focus:border-lime-400 focus:ring-2 focus:ring-lime-400/15" @if($type === 'password') autocomplete="new-password" minlength="8" @endif>
                    @error($name)<p class="text-xs text-red-400">{{ $message }}</p>@enderror
                </div>
            @endforeach
        @endforeach
        <label class="flex items-start gap-3 text-sm text-zinc-400"><input type="checkbox" name="acknowledge" value="1" required @checked(old('acknowledge')) class="mt-1 accent-lime-400"> Saya memahami bahwa akun baru harus ditinjau dan diaktifkan oleh admin.</label>
        @error('acknowledge')<p class="text-xs text-red-400">{{ $message }}</p>@enderror
        <button type="submit" class="w-full rounded-xl bg-lime-400 px-5 py-3.5 text-sm font-extrabold text-[#092817] transition hover:bg-lime-300">Daftar Sebagai Mitra &rarr;</button>
    </form>
    <p class="mt-6 text-center text-sm text-zinc-400">Sudah punya akun? <a href="{{ route('login') }}" class="font-semibold text-lime-400">Masuk di sini</a></p>
</x-layouts::auth.split>
