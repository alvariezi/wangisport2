<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class ComplaintController extends Controller
{
    private function user(Request $r) { $u=$r->user(); abort_unless(in_array($u->role,['customer','tenant',null],true)&&$u->status==='active',403); return $u; }
    public function index(Request $r) { $u=$this->user($r); $rows=DB::table('user_complaints')->where('user_id',$u->id)->latest('id')->paginate(10); return view('support.index',compact('rows','u')); }
    public function store(Request $r) { $u=$this->user($r); $d=$r->validate(['subject'=>'required|string|max:150','message'=>'required|string|max:3000']); DB::table('user_complaints')->insert($d+['user_id'=>$u->id,'status'=>'open','created_at'=>now(),'updated_at'=>now()]); return back()->with('status','Pengaduan terkirim.'); }
}
