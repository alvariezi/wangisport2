<?php
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\DB;
use App\Support\Booking\MidtransGateway as Gateway;
Artisan::command('midtrans:reconcile-finance',function(){
 if(!Gateway::enabled()){$this->warn('Midtrans Sandbox belum aktif.');return;}
 $rows=DB::table('payments')->where('gateway','midtrans')->whereIn('status',['paid','refunded'])->where(fn($q)=>$q->whereNull('gateway_checked_at')->orWhere('gateway_checked_at','<=',now()->subMinutes(5)))->orderBy('gateway_checked_at')->limit(20)->get();
 foreach($rows as $p){try{$state=Gateway::sync($p->reference);$this->line($p->reference.': '.$state);}catch(\Throwable $e){DB::table('payments')->where('id',$p->id)->update(['gateway_checked_at'=>now()]);$this->warn('Perlu pemeriksaan: '.$p->reference);}}
})->purpose('Reconcile settled/refunded Midtrans sandbox payments');
Schedule::command('midtrans:reconcile-finance')->everyFiveMinutes()->withoutOverlapping();
