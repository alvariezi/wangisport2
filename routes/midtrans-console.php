<?php
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\DB;
use App\Support\Booking\MidtransGateway as Gateway;
Artisan::command('midtrans:sync',function(){
 if(!Gateway::enabled()){$this->warn('Midtrans Sandbox disabled.');return;}
 $rows=DB::table('payments')->where('gateway','midtrans')->where('status','pending')->where(fn($q)=>$q->whereNull('gateway_checked_at')->orWhere('gateway_checked_at','<=',now()->subMinute()))->orderByRaw('CASE WHEN gateway_checked_at IS NULL THEN 0 ELSE 1 END')->orderBy('gateway_checked_at')->limit(20)->get();
 foreach($rows as $p){try{Gateway::sync($p->reference);}catch(\Throwable $e){DB::table('payments')->where('id',$p->id)->update(['gateway_checked_at'=>now()]);$this->warn('Pemeriksaan gagal: '.$p->reference);}}
})->purpose('Check pending Midtrans sandbox payments');
Schedule::command('midtrans:sync')->everyMinute()->withoutOverlapping();
