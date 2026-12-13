@if(in_array($order->status,['pending','confirmed'],true) && $order->payment_expires_at)
<div id="payment-deadline" class="my-4 rounded-xl border border-amber-300 bg-amber-50 p-4 text-amber-900" role="status">
 <p class="text-xs font-bold uppercase">Selesaikan pembayaran dalam</p>
 <p id="payment-clock" class="mt-1 text-3xl font-black tabular-nums">--:--</p>
 <p class="text-sm">Selesaikan pembayaran atau dapatkan konfirmasi pengelola sebelum waktu berakhir agar reservasi tetap berlaku.</p>
 <p id="payment-clock-note" class="text-xs mt-1"></p>
</div>
@php
    $remainingSeconds = max(0,(int)now()->diffInSeconds(\Carbon\CarbonImmutable::parse($order->payment_expires_at,config('app.timezone')),false));
    $statusEndpoint = route('customer.lifecycle.status',$order->order_number);
    $detailEndpoint = route('customer.orders.show',$order->order_number);
@endphp
<script>
(()=>{const clock=document.getElementById('payment-clock'),note=document.getElementById('payment-clock-note');
 let remaining=@json($remainingSeconds), anchor=performance.now(), busy=false;
 const endpoint=@json($statusEndpoint);
 const original=@json($order->status); const detail=@json($detailEndpoint);
 const tick=()=>{const n=Math.max(0,remaining-Math.floor((performance.now()-anchor)/1000));clock.textContent=String(Math.floor(n/60)).padStart(2,'0')+':'+String(n%60).padStart(2,'0');if(n===0)note.textContent='Waktu pembayaran berakhir. Kami sedang memeriksa status reservasi Anda.';};
 async function sync(){if(busy)return;busy=true;try{const r=await fetch(endpoint,{headers:{Accept:'application/json'},cache:'no-store'});if(!r.ok)throw Error();const data=await r.json();if(data.status!==original||data.remaining===null){location.assign(detail);return;}remaining=data.remaining;anchor=performance.now();if(remaining>0)note.textContent='';tick();}catch(e){note.textContent='Koneksi terputus. Silakan periksa kembali status reservasi Anda.';}finally{busy=false;}}
 tick();setInterval(tick,1000);setInterval(sync,5000);})();
</script>
@endif
