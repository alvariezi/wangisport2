<?php
namespace App\Support\Booking;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class SandboxFinance {
 public static function fail(string $message): never {throw ValidationException::withMessages(['finance'=>$message]);}
 // Call only inside a database transaction. Tenant lock serializes all wallet mutations.
 public static function wallet(int $tenant) {
  abort_unless(DB::table('tenants')->where('id',$tenant)->lockForUpdate()->first(),404);
  DB::table('sandbox_wallets')->insertOrIgnore(['tenant_id'=>$tenant,'available'=>0,'held'=>0,'created_at'=>now(),'updated_at'=>now()]);
  return DB::table('sandbox_wallets')->where('tenant_id',$tenant)->lockForUpdate()->first();
 }
 public static function move(int $tenant,string $key,string $kind,int $a,int $h):void {
  $w=self::wallet($tenant);if(DB::table('sandbox_wallet_entries')->where('event_key',$key)->exists())return;
  $available=(int)$w->available+$a;$held=(int)$w->held+$h;if($held<0)self::fail('Saldo tertahan tidak konsisten.');
  DB::table('sandbox_wallets')->where('tenant_id',$tenant)->update(['available'=>$available,'held'=>$held,'updated_at'=>now()]);
  DB::table('sandbox_wallet_entries')->insert(['tenant_id'=>$tenant,'event_key'=>$key,'kind'=>$kind,'available_delta'=>$a,'held_delta'=>$h,'available_after'=>$available,'held_after'=>$held,'created_at'=>now(),'updated_at'=>now()]);
 }
 // Invoked after authenticated GET Status and payment update, inside the same transaction.
 public static function reconcile($p,$o,$bs,array $d):void {
  if($p->gateway!=='midtrans'||$bs->count()!==1||!in_array($d['transaction_status']??'', ['settlement','refund','partial_refund','chargeback','partial_chargeback'],true))return;
  $b=$bs->first();$tenant=(int)$b->tenant_id;self::wallet($tenant);
  $s=DB::table('sandbox_settlements')->where('payment_id',$p->id)->lockForUpdate()->first();
  $state=$d['transaction_status']??'';
  if(!$s&&$state==='settlement'&&$p->status==='paid'&&$b->source==='online'&&in_array($o->status,['paid','completed'],true)&&in_array($b->status,['paid','completed'],true)){
   $gross=(int)$p->amount;$fee=(int)$b->commission_amount;$net=(int)$b->net_amount;
   if($gross<=0||$fee<0||$net<0||$gross!==$fee+$net||$gross!==(int)$b->subtotal_amount||$gross!==(int)$o->grand_total_amount||DB::table('payments')->where('order_id',$o->id)->where('id','!=',$p->id)->whereIn('status',['paid','pending','refunded'])->exists())return;
   DB::table('sandbox_settlements')->insert(['payment_id'=>$p->id,'tenant_id'=>$tenant,'gross'=>$gross,'commission'=>$fee,'net'=>$net,'state'=>'credited','created_at'=>now(),'updated_at'=>now()]);
   self::move($tenant,'payment:'.$p->id.':credit','Pendapatan reservasi (uji coba)',$net,0);return;
  }
  if(!$s||$s->state==='reversed')return;
  if(in_array($state,['refund','partial_refund','chargeback','partial_chargeback'],true)){
   $confirmed=0;foreach(($d['refunds']??[]) as $refund){if(is_array($refund)&&!empty($refund['bank_confirmed_at'])&&preg_match('/^\d+(?:\.0{1,2})?$/D',(string)($refund['refund_amount']??'')))$confirmed+=(int)$refund['refund_amount'];}
   if($state==='refund'&&$confirmed===(int)$s->gross){self::move($tenant,'payment:'.$p->id.':reverse','Pengembalian dana penuh (uji coba)',-(int)$s->net,0);DB::table('sandbox_settlements')->where('id',$s->id)->update(['state'=>'reversed','updated_at'=>now()]);DB::table('sandbox_refund_requests')->where('payment_id',$p->id)->update(['status'=>'confirmed','updated_at'=>now()]);}
   else {DB::table('sandbox_settlements')->where('id',$s->id)->update(['state'=>'review','updated_at'=>now()]);DB::table('sandbox_refund_requests')->where('payment_id',$p->id)->update(['status'=>'review','updated_at'=>now()]);}
  }
 }
 public static function blocked(int $tenant):bool {return DB::table('sandbox_settlements')->where('tenant_id',$tenant)->whereIn('state',['review','refund_requested'])->exists();}
}
