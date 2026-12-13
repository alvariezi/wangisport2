<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Carbon\CarbonImmutable;
use App\Support\Booking\BookingLifecycle;
class ManualPaymentReviewController extends Controller {
 public function index(Request $r){abort_unless($r->user()->hasRole('admin'),403);BookingLifecycle::expireDue();$rows=DB::table('orders')->whereNotNull('user_id')->where('payment_preference','manual_transfer')->whereNull('tenant_transfer_snapshot')->whereIn('status',['pending','confirmed'])->whereNotExists(fn($q)=>$q->selectRaw('1')->from('payments')->whereColumn('payments.order_id','orders.id')->whereNotIn('status',['failed','expired','cancelled']))->latest('id')->paginate(15);return view('admin.operations.manual-payments',compact('rows'));}
 public function record(Request $r,string $number){abort_unless($r->user()->hasRole('admin'),403);$d=$r->validate(['reference'=>'required|string|max:140','amount'=>'required|integer|min:1','verified'=>'accepted']);DB::transaction(function()use($r,$number,$d){
  $o=DB::table('orders')->where('order_number',$number)->whereNotNull('user_id')->first();abort_unless($o,404);
  $bs=DB::table('court_bookings')->where('order_id',$o->id)->orderBy('id')->lockForUpdate()->get();$o=DB::table('orders')->where('id',$o->id)->lockForUpdate()->first();
  BookingLifecycle::guard($o);
  $items=DB::table('booking_items as i')->join('court_bookings as b','b.id','=','i.court_booking_id')->where('b.order_id',$o->id)->get(['b.booking_date','i.start_time_snapshot']);
  if($bs->count()!==1||$bs->first()->source!=='online'||!in_array($bs->first()->status,['pending','confirmed'],true)||!in_array($o->status,['pending','confirmed'],true)||$o->payment_preference!=='manual_transfer'||$o->tenant_transfer_snapshot!==null||(int)$d['amount']!==(int)$o->grand_total_amount||$items->isEmpty()||!$items->every(fn($i)=>CarbonImmutable::parse($i->booking_date.' '.$i->start_time_snapshot,'Asia/Jakarta')->isFuture())||DB::table('payments')->where('order_id',$o->id)->whereNotIn('status',['failed','expired','cancelled'])->exists())throw ValidationException::withMessages(['payment'=>'Pesanan tidak memenuhi syarat atau nominal tidak cocok. Periksa transaksi secara manual.']);
  $ref=trim($d['reference']);if($ref===''||DB::table('payments')->where('reference',$ref)->exists())throw ValidationException::withMessages(['reference'=>'Referensi sudah digunakan atau kosong.']);
  $now=now();DB::table('payments')->insert(['order_id'=>$o->id,'reference'=>$ref,'method'=>'manual_transfer','amount'=>$d['amount'],'status'=>'paid','paid_at'=>$now,'verified_by'=>$r->user()->id,'created_at'=>$now,'updated_at'=>$now]);DB::table('court_bookings')->where('order_id',$o->id)->update(['status'=>'paid','updated_at'=>$now]);DB::table('orders')->where('id',$o->id)->update(['status'=>'paid','payment_expires_at'=>null,'updated_at'=>$now]);
 },3);return back()->with('success','Pembayaran tercatat. Saldo tenant belum ditambah; settlement terpisah.');}
}
