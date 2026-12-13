<?php
namespace App\Support\Booking;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MidtransGateway {
 public static function enabled(): bool {return app()->environment('local','testing') && (bool)config('wangisport_midtrans.enabled') && str_starts_with((string)config('wangisport_midtrans.server_key'),'SB-Mid-server-');}
 private static function client(){abort_unless(self::enabled(),503,'Midtrans Sandbox belum dikonfigurasi.');return Http::withBasicAuth(config('wangisport_midtrans.server_key'),'')->acceptJson()->asJson()->connectTimeout(5)->timeout(12)->withoutRedirecting();}
 private static function fail(string $s): never {throw ValidationException::withMessages(['payment'=>$s]);}
 private static function lockedOrder(int $id): array {$bs=DB::table('court_bookings')->where('order_id',$id)->orderBy('id')->lockForUpdate()->get();$o=DB::table('orders')->where('id',$id)->lockForUpdate()->first();return [$bs,$o];}
 private static function future($bs): bool {if($bs->count()!==1)return false;$b=$bs->first();$items=DB::table('booking_items')->where('court_booking_id',$b->id)->get();return $items->isNotEmpty()&&$items->every(fn($i)=>CarbonImmutable::parse($b->booking_date.' '.$i->start_time_snapshot,'Asia/Jakarta')->isFuture());}
 public static function start($order,int $user): string {
  abort_unless(self::enabled(),503,'Midtrans Sandbox belum aktif.');
  // Reserve a payment before the outbound request. An ambiguous network result must never release the court.
  [$p,$deadline,$created]=DB::transaction(function()use($order,$user){
   [$bs,$o]=self::lockedOrder($order->id);abort_unless($o&&(int)$o->user_id===$user,404);
   BookingLifecycle::guard($o);
   if($o->status!=='pending'||$bs->count()!==1||$bs->first()->source!=='online'||$bs->first()->status!=='pending'||!self::future($bs)||$o->tenant_transfer_snapshot||!in_array($o->payment_preference,[null,'midtrans'],true)||!$o->payment_expires_at)self::fail('Pesanan tidak memenuhi syarat pembayaran gateway. Jangan pindahkan pembayaran yang sudah memiliki instruksi transfer.');
   $existing=DB::table('payments')->where('order_id',$o->id)->where('gateway','midtrans')->first();
   if($existing){if($existing->status==='pending'&&$existing->gateway_checkout_url)return [$existing,$o->payment_expires_at,false];self::fail('Transaksi gateway sudah dibuat. Periksa status atau hubungi admin; jangan membayar dua kali.');}
   if(BookingLifecycle::activePayment($o->id))self::fail('Sudah ada transaksi aktif.');
   if((int)$o->grand_total_amount<1)self::fail('Nominal tidak valid.');
   if(now()->diffInSeconds(CarbonImmutable::parse($o->payment_expires_at,config('app.timezone')),false)<360)self::fail('Sisa waktu kurang dari enam menit. Buat booking baru setelah pesanan kedaluwarsa.');
   $id=DB::table('payments')->insertGetId(['order_id'=>$o->id,'reference'=>'WSGW-'.Str::uuid(),'method'=>'midtrans','amount'=>$o->grand_total_amount,'status'=>'pending','gateway'=>'midtrans','gateway_state'=>'creating','created_at'=>now(),'updated_at'=>now()]);
   DB::table('orders')->where('id',$o->id)->update(['payment_preference'=>'midtrans','updated_at'=>now()]);
   return [DB::table('payments')->where('id',$id)->first(),$o->payment_expires_at,true];
  },3);
  if(!$created)return $p->gateway_checkout_url;
  $start=CarbonImmutable::now('Asia/Jakarta');$minutes=(int)floor($start->diffInSeconds(CarbonImmutable::parse($deadline,config('app.timezone')),false)/60);
  if($minutes<5)self::fail('Batas waktu hampir habis. Hubungi admin untuk pemeriksaan transaksi.');
  try{$r=self::client()->post('https://app.sandbox.midtrans.com/snap/v1/transactions',[
   'transaction_details'=>['order_id'=>$p->reference,'gross_amount'=>(int)$p->amount],
   'enabled_payments'=>config('wangisport_midtrans.channels'),
   'expiry'=>['start_time'=>$start->format('Y-m-d H:i:s O'),'unit'=>'minutes','duration'=>$minutes],
   'page_expiry'=>['unit'=>'minutes','duration'=>$minutes],
   'callbacks'=>['finish'=>route('customer.extra.checkout',$order->order_number)],
  ]);$url=$r->json('redirect_url');
  if(!$r->successful()||!is_string($url)||parse_url($url,PHP_URL_SCHEME)!=='https'||parse_url($url,PHP_URL_HOST)!=='app.sandbox.midtrans.com')throw new \RuntimeException('Invalid gateway response');
  }catch(\Throwable $e){DB::table('payments')->where('id',$p->id)->where('gateway_state','creating')->update(['gateway_state'=>'creation_unknown','updated_at'=>now()]);self::fail('Gateway belum memberikan hasil pasti. Jangan bayar ulang; gunakan Cek status atau hubungi admin.');}
  DB::table('payments')->where('id',$p->id)->where('gateway_state','creating')->update(['gateway_checkout_url'=>$url,'gateway_state'=>'checkout_ready','updated_at'=>now()]);
  return $url;
 }
 public static function signature(array $d): bool {
  foreach(['order_id','status_code','gross_amount','signature_key'] as $k)if(!isset($d[$k])||!is_string($d[$k]))return false;
  return self::enabled()&&filled(config('wangisport_midtrans.signature_secret_key'))&&hash_equals(hash('sha512',$d['order_id'].$d['status_code'].$d['gross_amount'].config('wangisport_midtrans.signature_secret_key')),$d['signature_key']);
 }
 public static function sync(string $ref): string {
  $p=DB::table('payments')->where('gateway','midtrans')->where('reference',$ref)->first();abort_unless($p,404);
  try{$r=self::client()->get('https://api.sandbox.midtrans.com/v2/'.rawurlencode($ref).'/status');}catch(\Throwable $e){throw new \RuntimeException('Gateway tidak dapat dihubungi.');}
  // Snap returns 404 before channel selection. It is not proof of cancellation.
  if($r->status()===404||(string)$r->json('status_code')==='404'){
   DB::table('payments')->where('id',$p->id)->update(['gateway_checked_at'=>now()]);
   $o=DB::table('orders')->where('id',$p->order_id)->first();
   if($p->status==='pending'&&$o&&BookingLifecycle::overdue($o)&&$p->gateway_checkout_url){
    $token=basename((string)parse_url($p->gateway_checkout_url,PHP_URL_PATH));
    if(preg_match('/^[a-zA-Z0-9-]{10,100}$/D',$token)){
     $cancel=self::client()->post('https://app.sandbox.midtrans.com/snap/v1/transactions/'.rawurlencode($token).'/cancel',[]);
     if($cancel->successful()&&is_string($cancel->json('canceled_at'))){
      $check=self::client()->get('https://api.sandbox.midtrans.com/v2/'.rawurlencode($ref).'/status');
      if($check->status()===404||(string)$check->json('status_code')==='404')return DB::transaction(function()use($p){
       [$bs,$o]=self::lockedOrder($p->order_id);$p=DB::table('payments')->where('id',$p->id)->lockForUpdate()->first();
       if($p->status!=='pending'||$p->gateway_transaction_id||!$o||$o->status!=='pending'||$o->payment_preference!=='midtrans'||!BookingLifecycle::overdue($o)||$bs->count()!==1||$bs->first()->status!=='pending'||$bs->first()->source!=='online')return 'review';
       DB::table('payments')->where('id',$p->id)->update(['status'=>'expired','gateway_state'=>'session_cancelled','gateway_checked_at'=>now(),'updated_at'=>now()]);
       DB::table('orders')->where('id',$o->id)->update(['status'=>'expired','payment_expires_at'=>null,'updated_at'=>now()]);
       DB::table('court_bookings')->where('order_id',$o->id)->update(['status'=>'expired','cancellation_reason'=>'Sesi gateway dibatalkan setelah batas waktu.','updated_at'=>now()]);return 'session_cancelled';
      },3);
     }
    }
   }
   return 'not_found';
  }
  if(!$r->successful())throw new \RuntimeException('Status gateway belum dapat diperiksa.');
  $d=$r->json();if(!is_array($d)||($d['order_id']??null)!==$ref||!preg_match('/^\d+(?:\.0{1,2})?$/D',(string)($d['gross_amount']??''))||(int)$d['gross_amount']!==(int)$p->amount||($d['currency']??'IDR')!=='IDR'||!is_string($d['transaction_id']??null)||$d['transaction_id']===''||strlen($d['transaction_id'])>100)throw new \RuntimeException('Identitas atau nominal gateway tidak cocok.');
  return DB::transaction(function()use($p,$d){
   [$bs,$o]=self::lockedOrder($p->order_id);$p=DB::table('payments')->where('id',$p->id)->lockForUpdate()->first();
   if(!$o||($p->gateway_transaction_id&&$p->gateway_transaction_id!==$d['transaction_id']))throw new \RuntimeException('Identitas transaksi berubah.');
   $s=(string)($d['transaction_status']??'');$state=in_array($s,['pending','settlement','capture','deny','cancel','expire','failure','refund','partial_refund','chargeback','partial_chargeback','authorize'],true)?$s:'unknown';
   $meta=['gateway_state'=>$state,'gateway_checked_at'=>now(),'updated_at'=>now()];if(!in_array($s,['deny','failure'],true))$meta['gateway_transaction_id']=$d['transaction_id'];
   $type=(string)($d['payment_type']??'');if(in_array($type,['qris','gopay','shopeepay','bank_transfer','echannel','permata_va','cstore','ovo','dana'],true))$meta['method']='midtrans_'.$type;
   $paid=$s==='settlement'||($s==='capture'&&($d['fraud_status']??null)==='accept');
   $terminal=in_array($s,['cancel','expire'],true); // Snap may allow retries after deny/failure.
   $valid=$bs->count()===1&&$bs->first()->source==='online'&&$bs->first()->status==='pending'&&$o->status==='pending'&&$o->payment_preference==='midtrans'&&(int)$o->grand_total_amount===(int)$p->amount;
   if($paid&&$p->status==='pending'&&$valid&&self::future($bs)){
    $meta['status']='paid';$meta['paid_at']=now();DB::table('orders')->where('id',$o->id)->update(['status'=>'paid','payment_expires_at'=>null,'updated_at'=>now()]);DB::table('court_bookings')->where('order_id',$o->id)->update(['status'=>'paid','updated_at'=>now()]);
   }elseif($paid&&$p->status!=='paid'){$meta['gateway_state']='review_paid';}
   elseif($terminal&&$p->status==='pending'&&$valid){$meta['status']=$s==='expire'?'expired':'failed';DB::table('orders')->where('id',$o->id)->update(['status'=>$meta['status'],'payment_expires_at'=>null,'updated_at'=>now()]);DB::table('court_bookings')->where('order_id',$o->id)->update(['status'=>$meta['status'],'cancellation_reason'=>'Gateway: '.$s,'updated_at'=>now()]);}
   elseif($terminal&&$p->status==='paid'){$meta['gateway_state']='review_conflict';}
   elseif(in_array($s,['refund','partial_refund','chargeback','partial_chargeback'],true)){$meta['gateway_state']='review_'.$s; if($s==='refund'&&$p->status==='paid')$meta['status']='refunded';}
   // Never downgrade a paid booking or reopen slots on refunds/chargebacks here.
   DB::table('payments')->where('id',$p->id)->update($meta);
   SandboxFinance::reconcile(DB::table('payments')->where('id',$p->id)->first(),DB::table('orders')->where('id',$o->id)->first(),DB::table('court_bookings')->where('order_id',$o->id)->get(),$d);
   return $meta['gateway_state'];
  },3);
 }
}
