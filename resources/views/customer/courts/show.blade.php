<x-layouts.customer :title="'Detail Lapangan - Wangisport'">
    @php
        $hari = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
    @endphp

    <section class="bg-[#0B2416] px-6 py-10 text-white sm:px-8 lg:px-16">
        <div class="mx-auto max-w-7xl">
            <a href="{{ route('customer.catalog') }}" class="mb-5 inline-flex items-center gap-2 text-sm font-semibold text-lime-300 hover:text-lime-200">
                &larr; Kembali ke Daftar Lapangan
            </a>
            <p class="text-xs font-bold uppercase tracking-widest text-lime-300">Detail Lapangan Wangisport</p>
            <h1 class="mt-2 text-3xl font-black uppercase tracking-tight sm:text-4xl">{{ $courtData->court_name }}</h1>
            <p class="mt-3 text-sm text-slate-300">{{ $courtData->venue_name }} &middot; {{ $courtData->tenant_name }}</p>
        </div>
    </section>

    <section class="bg-[#F8FAFC] px-6 py-10 text-slate-900 sm:px-8 lg:px-16">
        <div class="mx-auto grid max-w-7xl gap-7 lg:grid-cols-5">
            <div class="space-y-5 lg:col-span-3">
                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-slate-900 shadow-sm">
                    <img src="{{ $courtData->gambar ? asset('storage/' . $courtData->gambar) : asset('rectangle-6.png') }}"
                         alt="Foto {{ $courtData->court_name }}"
                         class="h-64 w-full object-cover sm:h-96"
                         onerror="this.onerror=null;this.src='{{ asset('rectangle-6.png') }}';">
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h2 class="text-lg font-extrabold">Informasi Lapangan</h2>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div><p class="text-xs text-slate-500">Jenis olahraga</p><p class="mt-1 font-bold capitalize">{{ $courtData->type }}</p></div>
                        <div><p class="text-xs text-slate-500">Jenis permukaan</p><p class="mt-1 font-bold">{{ $courtData->surface_type ?: 'Belum ditentukan' }}</p></div>
                        <div><p class="text-xs text-slate-500">Venue</p><p class="mt-1 font-bold">{{ $courtData->venue_name }}</p></div>
                        <div><p class="text-xs text-slate-500">Pengelola</p><p class="mt-1 font-bold">{{ $courtData->tenant_name }}</p></div>
                    </div>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h2 class="text-lg font-extrabold">Ulasan Lapangan</h2>
                    <p class="mt-2 text-sm text-slate-600">{{ $ratingCount }} ulasan @if($ratingCount) · {{ number_format($ratingAverage,1,',','.') }}/5 @endif</p>
                    @forelse($courtReviews as $review)
                        <div class="mt-4 border-t border-slate-200 pt-4"><p class="font-bold text-emerald-800">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5-$review->rating) }}</p><p class="text-sm">{{ $review->comment }}</p><p class="text-xs text-slate-500">Pelanggan terverifikasi · {{ $review->created_at }}</p></div>
                    @empty<p class="mt-3 text-sm text-slate-500">Belum ada ulasan.</p>@endforelse
                </div>
            </div>

            <div class="lg:col-span-2">
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <p class="text-xs font-bold uppercase tracking-widest text-emerald-700">Reservasi lapangan</p>
                    <h2 class="mt-2 text-2xl font-black">Atur Jadwal Bermain</h2>
                    <p class="mt-1 text-sm text-slate-500">Pilih tanggal dan jam yang sesuai dengan rencana Anda.</p>
                    @if($startingPrice !== null)
                        <div class="mt-5 rounded-xl bg-lime-50 p-4"><p class="text-xs text-slate-600">Harga mulai dari</p><p class="text-2xl font-black">Rp {{ number_format($startingPrice,0,',','.') }}</p><p class="text-xs text-slate-500">Per slot</p></div>
                    @endif
                    @if($errors->any())
                        <div role="alert" class="mt-4 rounded-xl bg-red-50 p-3 text-sm text-red-800">{{ $errors->first() }}</div>
                    @endif
                    <form method="GET" action="{{ route('customer.courts.show',$courtData->id) }}" class="mt-6">
                        <label for="date" class="block text-sm font-bold">1. Pilih tanggal bermain</label>
                        <div class="mt-2 flex gap-2">
                            <input id="date" type="date" name="date" value="{{ $date }}" min="{{ now('Asia/Jakarta')->toDateString() }}" required class="min-w-0 flex-1 rounded-xl border border-slate-300 bg-white p-3 text-sm text-slate-900">
                            <button class="rounded-xl bg-slate-900 px-4 text-sm font-bold text-white">Cek</button>
                        </div>
                    </form>
                    <form method="POST" action="{{ route('customer.booking.process') }}" id="booking-form" class="mt-6">
                        @csrf
                        <input type="hidden" name="court_id" value="{{ $courtData->id }}">
                        <input type="hidden" name="date" value="{{ $date }}">
                        <input type="hidden" name="checkout_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                        <h3 class="text-sm font-bold">2. Pilih satu atau beberapa jam bermain</h3>
                        <p class="mt-1 text-xs text-slate-500">{{ \Carbon\Carbon::parse($date)->locale('id')->translatedFormat('l, d F Y') }} · WIB</p>
                        <div class="mt-3 flex flex-wrap gap-4 text-xs text-slate-600"><span>● Tersedia</span><span class="text-lime-700">● Dipilih</span><span class="text-slate-400">● Tidak tersedia</span></div>
                        <div class="mt-3 grid grid-cols-2 gap-2">
                            @forelse($dailySlots as $slot)
                                <label class="relative block">
                                    <input type="checkbox" name="slot_ids[]" value="{{ $slot->id }}" data-price="{{ $slot->base_price }}" data-time="{{ substr($slot->start_time,0,5) }} – {{ substr($slot->end_time,0,5) }}" @disabled(!$slot->available) class="peer sr-only">
                                    <span class="block rounded-xl border border-slate-200 p-3 text-center peer-checked:border-lime-600 peer-checked:bg-lime-100 peer-focus-visible:ring-2 peer-focus-visible:ring-lime-600 peer-disabled:bg-slate-100 peer-disabled:text-slate-400 {{ $slot->available ? 'cursor-pointer hover:border-lime-500' : 'cursor-not-allowed' }}">
                                        <span class="block text-sm font-extrabold">{{ substr($slot->start_time,0,5) }} – {{ substr($slot->end_time,0,5) }}</span>
                                        <span class="mt-1 block text-xs">Rp {{ number_format($slot->base_price,0,',','.') }}</span>
                                        <span data-slot-state class="block text-[10px]">{{ $slot->available ? 'Tersedia' : 'Tidak tersedia' }}</span>
                                    </span>
                                </label>
                            @empty
                                <p class="col-span-2 rounded-xl border border-dashed border-slate-300 p-5 text-center text-sm text-slate-500">Belum ada jadwal pada tanggal ini. Pilih tanggal lain.</p>
                            @endforelse
                        </div>
                        <div class="mt-6 rounded-xl bg-slate-50 p-4">
                            <h3 class="text-sm font-extrabold">3. Ringkasan pemesanan</h3>
                            <div class="mt-3 flex justify-between gap-2 text-sm"><span class="text-slate-500">Jam bermain</span><span id="summary-time">Belum dipilih</span></div>
                            <div class="mt-3 flex items-center justify-between border-t border-slate-200 pt-3"><span class="text-sm font-bold">Total harga</span><span id="summary-price" class="text-xl font-black">Rp 0</span></div>
                        </div>
                        @guest
                            <a href="{{ route('login') }}" class="mt-4 block rounded-xl bg-[#84CC16] px-5 py-3 text-center text-sm font-extrabold text-slate-950">Masuk untuk Booking &rarr;</a>
                            <p class="mt-2 text-center text-xs text-slate-500">Masuk terlebih dahulu, lalu pilih kembali jadwal Anda.</p>
                        @else
                            @if(auth()->user()->hasRole('customer'))
                                <button id="booking-submit" disabled class="mt-4 w-full rounded-xl bg-[#84CC16] px-5 py-3 text-sm font-extrabold text-slate-950 hover:bg-lime-400 disabled:cursor-not-allowed disabled:opacity-50">Lanjut ke Checkout &rarr;</button>
                            @else
                                <p class="mt-4 text-sm text-slate-500">Gunakan akun pelanggan aktif untuk memesan.</p>
                            @endif
                        @endguest
                        <p class="mt-3 text-xs leading-relaxed text-slate-500">Slot dikunci sementara saat pesanan dibuat. Ketersediaan diperiksa otomatis setiap 5 detik.</p>
                    </form>
                    @php($availabilityEndpoint = route('booking.availability',$courtData->id))
                    <script>
                        (() => {
                            const form = document.getElementById('booking-form');
                            const update = () => {
                                const slots = [...form.querySelectorAll('input[name="slot_ids[]"]:checked')];
                                document.getElementById('summary-time').textContent = slots.map(s => s.dataset.time).join(', ') || 'Belum dipilih';
                                document.getElementById('summary-price').textContent = 'Rp ' + slots.reduce((total,s) => total + Number(s.dataset.price),0).toLocaleString('id-ID');
                                const button = document.getElementById('booking-submit');
                                if (button) button.disabled = !slots.length;
                            };
                            form.addEventListener('change', update); update();
                            const endpoint=@json($availabilityEndpoint);
                            const date=@json($date); let refreshing=false, submitting=false, stale=false;
                            const message=document.createElement('p');message.className='mt-2 text-xs text-slate-600';form.append(message);
                            async function refresh(){if(refreshing||submitting)return;refreshing=true;try{
                                const response=await fetch(endpoint+'?date='+encodeURIComponent(date),{headers:{Accept:'application/json'},cache:'no-store'});
                                if(!response.ok)throw Error();const data=await response.json();const map=new Map(data.slots.map(s=>[String(s.id),s]));
                                const inputs=[...form.querySelectorAll('input[name="slot_ids[]"]')];
                                stale=inputs.length!==map.size||inputs.some(input=>!map.has(input.value)||Number(input.dataset.price)!==map.get(input.value).price);
                                for(const input of inputs){const s=map.get(input.value);input.disabled=stale||!s||!s.available;if(input.disabled)input.checked=false;const card=input.nextElementSibling;card.classList.toggle('cursor-not-allowed',input.disabled);card.classList.toggle('cursor-pointer',!input.disabled);card.classList.toggle('hover:border-lime-500',!input.disabled);input.closest('label').querySelector('[data-slot-state]').textContent=input.disabled?'Tidak tersedia':'Tersedia';}
                                update();message.textContent=stale?'Jadwal atau harga berubah. Muat ulang halaman.':'Ketersediaan diperbarui otomatis.';
                            }catch(e){message.textContent='Koneksi gagal. Server tetap memvalidasi saat pemesanan.';}finally{refreshing=false;}}
                            setInterval(refresh,5000);
                            form.addEventListener('submit',e=>{if(stale){e.preventDefault();return;}submitting=true;});
                            form.addEventListener('submit', () => { const b = document.getElementById('booking-submit'); if (b) b.disabled = true; });
                        })();
                    </script>
                </div>
            </div>
        </div>
    </section>
</x-layouts.customer>
