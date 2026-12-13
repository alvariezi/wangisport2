<?php
namespace App\Http\Controllers\Tenant;
use App\Http\Controllers\Controller;
use App\Support\Tenancy\CurrentTenant;
use App\Support\Booking\TenantTransfer;
use App\Support\Booking\BookingLifecycle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Carbon\CarbonImmutable;
class TenantTransferController extends Controller {
 public function record(Request $r,int $id){$tenant=(int)app(CurrentTenant::class)->get()->id;abort_unless($r->user()->hasRole('tenant') && DB::table('user_tenant_roles')->where('tenant_id',$tenant)->where('user_id',$r->user()->id)->where('role','owner')->exists(),403);$d=$r->validate(['reference'=>'required|string|max:140','amount'=>'required|integer|min:1','verified'=>'accepted']);DB::transaction(function()use($r,$id,$tenant,$d){
  $booking=DB::table('court_bookings')->where('id',$id)->where('tenant_id',$tenant)->first();abort_unless($booking,404);$o=DB::table('orders')->where('id',$booking->order_id)->whereNotNull('user_id')->first();abort_unless($o,404);
  $bs=DB::table('court_bookings')->where('order_id',$o->id)->orderBy('id')->lockForUpdate()->get();$o=DB::table('orders')->where('id',$o->id)->lockForUpdate()->first();
  BookingLifecycle::guard($o);$transfer=TenantTransfer::details($o);abort_unless($transfer && (int)$transfer['tenant_id']===$tenant,422,'Instruksi rekening tenant belum diterbitkan.');
  $items=DB::table('booking_items as i')->join('court_bookings as b','b.id','=','i.court_booking_id')->where('b.order_id',$o->id)->get(['b.booking_date','i.start_time_snapshot']);
  if($bs->count()!==1||(int)$bs->first()->tenant_id!==$tenant|| (int)$bs->first()->id!==$id||$bs->first()->source!=='online'||!in_array($bs->first()->status,['pending','confirmed'],true)||!in_array($o->status,['pending','confirmed'],true)||$o->payment_preference!=='manual_transfer'||(int)$d['amount']!==(int)$o->grand_total_amount||$items->isEmpty()||!$items->every(fn($i)=>CarbonImmutable::parse($i->booking_date.' '.$i->start_time_snapshot,'Asia/Jakarta')->isFuture())||DB::table('payments')->where('order_id',$o->id)->whereNotIn('status',['failed','expired','cancelled'])->exists())throw ValidationException::withMessages(['payment'=>'Pesanan tidak memenuhi syarat atau nominal tidak cocok. Periksa transaksi secara manual.']);
  $ref=trim($d['reference']);if($ref===''||DB::table('payments')->where('reference',$ref)->exists())throw ValidationException::withMessages(['reference'=>'Referensi sudah digunakan atau kosong.']);
  $now=now();$paymentId=DB::table('payments')->insertGetId(['order_id'=>$o->id,'reference'=>$ref,'method'=>'tenant_transfer','amount'=>$d['amount'],'status'=>'paid','paid_at'=>$now,'verified_by'=>$r->user()->id,'created_at'=>$now,'updated_at'=>$now]);DB::table('tenant_commission_dues')->insert(['court_booking_id'=>$id,'tenant_id'=>$tenant,'payment_id'=>$paymentId,'amount'=>$bs->first()->commission_amount,'status'=>(int)$bs->first()->commission_amount===0?'paid':'pending','created_at'=>$now,'updated_at'=>$now]);DB::table('court_bookings')->where('order_id',$o->id)->update(['status'=>'paid','updated_at'=>$now]);DB::table('orders')->where('id',$o->id)->update(['status'=>'paid','payment_expires_at'=>null,'updated_at'=>$now]);
 },3);return back()->with('success','Transfer diterima tenant dan pesanan lunas. Komisi dicatat terpisah; saldo digital tidak bertambah.');}

}
