<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Support\Booking\MidtransGateway as Gateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class MidtransReviewController extends Controller {
 public function index(Request $r){abort_unless($r->user()->hasRole('admin'),403);$rows=DB::table('payments as p')->join('orders as o','o.id','=','p.order_id')->where('p.gateway','midtrans')->select('p.*','o.order_number','o.status as order_status')->latest('p.id')->paginate(20);return view('admin.operations.midtrans',compact('rows'));}
 public function sync(Request $r,int $id){abort_unless($r->user()->hasRole('admin'),403);$p=DB::table('payments')->where('id',$id)->where('gateway','midtrans')->first();abort_unless($p,404);try{$s=Gateway::sync($p->reference);}catch(\Throwable $e){return back()->withErrors(['payment'=>'Gagal memeriksa gateway. Periksa konfigurasi atau dashboard Midtrans.']);}return back()->with('status','Hasil pemeriksaan gateway: '.$s);}
}
