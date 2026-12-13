<form method="GET" class="flex flex-wrap items-end gap-3 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
<label class="text-sm">Dari tanggal<input type="date" name="from" value="{{ $from }}" required class="block rounded-lg border border-zinc-300 bg-transparent p-2"></label>
<label class="text-sm">Sampai tanggal<input type="date" name="to" value="{{ $to }}" required class="block rounded-lg border border-zinc-300 bg-transparent p-2"></label>
<button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Terapkan</button></form>
