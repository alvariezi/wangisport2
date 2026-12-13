<?php
namespace App\Support\Booking;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Carbon\CarbonImmutable;
class BookingLifecycle {
 public static function deadline(string $date,string $start): \Carbon\CarbonImmutable {
  $limit=CarbonImmutable::now(config('app.timezone'))->addMinutes(15);
  $play=CarbonImmutable::parse($date.' '.$start,'Asia/Jakarta')->setTimezone(config('app.timezone'));
  return $limit->lessThan($play)?$limit:$play;
 }
 public static function overdue($order): bool {
  return $order->payment_expires_at!==null && CarbonImmutable::parse($order->payment_expires_at,config('app.timezone'))->lessThanOrEqualTo(CarbonImmutable::now(config('app.timezone')));
 }
 public static function guard($order): void {
  if(self::overdue($order)) throw ValidationException::withMessages(['booking'=>'Batas pembayaran telah berakhir. Buat pesanan baru.']);
 }
 public static function activePayment(int $id): bool {
  return DB::table('payments')->where('order_id',$id)->whereNotIn('status',['failed','expired','cancelled'])->exists();
 }
 public static function expireDue(?int $court=null,?string $date=null,?int $user=null): int {
  $q=DB::table('orders')->whereNotNull('user_id')->whereIn('status',['pending','confirmed'])->whereNotNull('payment_expires_at')->where('payment_expires_at','<=',now());
  if($user!==null)$q->where('user_id',$user);
  if($court!==null)$q->whereExists(function($s)use($court,$date){$s->selectRaw('1')->from('court_bookings as b')->join('booking_items as i','i.court_booking_id','=','b.id')->whereColumn('b.order_id','orders.id')->where('i.court_id',$court)->where('b.booking_date',$date);});
  $count=0;
  $q->select('id')->chunkById(100,function($rows)use(&$count){foreach($rows as $row){$count+=DB::transaction(function()use($row){
   $bs=DB::table('court_bookings')->where('order_id',$row->id)->orderBy('id')->lockForUpdate()->get();
   $o=DB::table('orders')->where('id',$row->id)->lockForUpdate()->first();
   if(!$o||!in_array($o->status,['pending','confirmed'],true)||!self::overdue($o)||$bs->count()!==1||$bs->first()->source!=='online'||!in_array($bs->first()->status,['pending','confirmed'],true)||self::activePayment($o->id))return 0;
   DB::table('court_bookings')->where('order_id',$o->id)->update(['status'=>'expired','cancellation_reason'=>'Batas waktu pembayaran berakhir.','updated_at'=>now()]);
   DB::table('orders')->where('id',$o->id)->update(['status'=>'expired','updated_at'=>now()]);return 1;
  },3);}});return $count;
 }
}
