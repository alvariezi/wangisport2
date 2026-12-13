<form method="GET" class="flex flex-wrap items-end gap-3 rounded-2xl border border-zinc-800 bg-zinc-900 p-4 text-sm">
<label>Dari tanggal<input type="date" name="from" value="{{ $from }}" required class="mt-1 block rounded-lg border border-zinc-700 bg-zinc-950 p-2"></label>
<label>Sampai tanggal<input type="date" name="to" value="{{ $to }}" required class="mt-1 block rounded-lg border border-zinc-700 bg-zinc-950 p-2"></label>
<button class="rounded-lg bg-emerald-500 px-4 py-2 font-bold text-zinc-950">Filter</button><a href="{{ url()->current() }}" class="p-2 text-zinc-400">Reset</a>
</form>
