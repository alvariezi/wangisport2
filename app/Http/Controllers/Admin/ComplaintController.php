<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class ComplaintController extends Controller
{
 public function index(Request $r) {
  $d=$r->validate(['status'=>'nullable|in:open,in_progress,resolved','q'=>'nullable|string|max:100']);
  $base=DB::table('user_complaints as c')->join('users as u','u.id','=','c.user_id');
  $stats=['Baru'=>(clone $base)->where('c.status','open')->count(),'Diproses'=>(clone $base)->where('c.status','in_progress')->count(),'Selesai'=>(clone $base)->where('c.status','resolved')->count()];
  $rows=$base->when($d['status']??null,fn($q,$s)=>$q->where('c.status',$s))->when($d['q']??null,fn($q,$s)=>$q->where(fn($x)=>$x->where('c.subject','like','%'.$s.'%')->orWhere('u.name','like','%'.$s.'%')))->select('c.*','u.name','u.role')->latest('c.id')->paginate(15)->withQueryString();
  return view('admin.reports.complaints',compact('rows','stats'));
 }
 public function update(Request $r,int $id) {
  $d=$r->validate(['status'=>'required|in:in_progress,resolved','admin_reply'=>'required|string|max:3000']);
  DB::transaction(function() use($r,$id,$d){$c=DB::table('user_complaints')->where('id',$id)->lockForUpdate()->first();abort_unless($c,404);if($c->status==='resolved') throw \Illuminate\Validation\ValidationException::withMessages(['status'=>'Pengaduan sudah selesai.']);DB::table('user_complaints')->where('id',$id)->update($d+['reviewed_by'=>$r->user()->id,'reviewed_at'=>now(),'updated_at'=>now()]);},3);
  return back()->with('status','Pengaduan diperbarui.');
 }
}
