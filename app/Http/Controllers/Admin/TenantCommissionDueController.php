<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class TenantCommissionDueController extends Controller {
 public function index(){ $rows=DB::table('tenant_commission_dues as d')->join('tenants as t','t.id','=','d.tenant_id')->join('court_bookings as b','b.id','=','d.court_booking_id')->join('orders as o','o.id','=','b.order_id')->select('d.*','t.display_name','o.order_number')->latest('d.id')->paginate(20);return view('admin.operations.commission-dues',compact('rows')); }
 public function record(Request $r,int $id){$data=$r->validate(['reference'=>'required|string|max:150','amount'=>'required|integer|min:1','verified'=>'accepted']);DB::transaction(function()use($r,$id,$data){$d=DB::table('tenant_commission_dues')->where('id',$id)->lockForUpdate()->first();abort_unless($d,404);$ref=trim($data['reference']);if($d->status!=='pending'||(int)$d->amount!==(int)$data['amount']||$ref===''||DB::table('tenant_commission_dues')->where('reference',$ref)->exists())throw ValidationException::withMessages(['amount'=>'Tagihan sudah diproses, nominal salah, atau referensi sudah digunakan.']);DB::table('tenant_commission_dues')->where('id',$id)->update(['status'=>'paid','reference'=>$ref,'reviewed_by'=>$r->user()->id,'paid_at'=>now(),'updated_at'=>now()]);},3);return back()->with('status','Setoran komisi tercatat.');}
}
