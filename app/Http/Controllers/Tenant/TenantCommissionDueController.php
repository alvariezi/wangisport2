<?php
namespace App\Http\Controllers\Tenant;
use App\Http\Controllers\Controller;
use App\Support\Tenancy\CurrentTenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class TenantCommissionDueController extends Controller {
 public function index(Request $r){$tenant=(int)app(CurrentTenant::class)->get()->id;abort_unless(DB::table('user_tenant_roles')->where('tenant_id',$tenant)->where('user_id',$r->user()->id)->where('role','owner')->exists(),403);$rows=DB::table('tenant_commission_dues as d')->join('court_bookings as b','b.id','=','d.court_booking_id')->join('orders as o','o.id','=','b.order_id')->where('d.tenant_id',$tenant)->select('d.*','o.order_number')->latest('d.id')->paginate(20);$due=DB::table('tenant_commission_dues')->where('tenant_id',$tenant)->where('status','pending')->sum('amount');return view('tenant.finance.commission-dues',compact('rows','due'));}
}
