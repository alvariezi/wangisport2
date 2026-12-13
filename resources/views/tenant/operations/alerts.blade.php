@if(session('success'))<div class="rounded-xl border border-emerald-800 bg-emerald-950 p-4 text-emerald-300">{{ session('success') }}</div>@endif
@if($errors->any())<div class="rounded-xl border border-red-800 bg-red-950 p-4 text-red-300"><ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
