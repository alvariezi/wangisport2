<?php
namespace App\Http\Controllers\Customer;
use App\Http\Controllers\Controller;
use App\Support\Booking\MidtransGateway as Gateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class MidtransController extends Controller {
 private function order(Request $r,string $number){abort_unless($r->user()->hasRole('customer'),403);$o=DB::table('orders')->where('user_id',$r->user()->id)->where('order_number',$number)->first();abort_unless($o,404);return $o;}
 public function start(Request $r,string $number){$o=$this->order($r,$number);return redirect()->away(Gateway::start($o,$r->user()->id));}
 public function sync(Request $r,string $number){$o=$this->order($r,$number);$p=DB::table('payments')->where('order_id',$o->id)->where('gateway','midtrans')->first();abort_unless($p,404);try{$s=Gateway::sync($p->reference);}catch(\Throwable $e){return back()->withErrors(['payment'=>'Status belum dapat dipastikan. Jangan membayar ulang.']);}return back()->with('success',$s==='not_found'?'Gateway belum mencatat transaksi pembayaran; slot tetap ditahan.':'Status gateway diperiksa: '.$s);}
 public function webhook(Request $r){$d=$r->json()->all();abort_unless(Gateway::signature($d),403);if(!DB::table('payments')->where('gateway','midtrans')->where('reference',$d['order_id'])->exists())return response()->json(['ok'=>true]);try{$s=Gateway::sync($d['order_id']);}catch(\Throwable $e){return response()->json(['ok'=>false],503);}return response()->json(['ok'=>$s!=='not_found'],$s==='not_found'?503:200);}
}
