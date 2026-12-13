<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Contracts\Encryption\DecryptException;
class TenantBankReviewController extends Controller
{
    public function index(){
        $rows=DB::table('tenant_bank_accounts as a')->join('tenants as t','t.id','=','a.tenant_id')->select('a.*','t.display_name')->latest('a.id')->paginate(20);
        return response()->view('admin.operations.bank-review',compact('rows'))->header('Cache-Control','no-store');
    }
    public function show(int $id){
        $a=DB::table('tenant_bank_accounts as a')->join('tenants as t','t.id','=','a.tenant_id')->select('a.*','t.display_name')->where('a.id',$id)->first();abort_unless($a,404);
        try{$number=Crypt::decryptString($a->account_number_cipher);}catch(DecryptException){abort(422,'Nomor rekening tidak dapat didekripsi.');}
        return response()->view('admin.operations.bank-detail',compact('a','number'))->header('Cache-Control','no-store');
    }
    public function review(Request $r,int $id){
        $d=$r->validate(['action'=>'required|in:verify,reject']);
        DB::transaction(function()use($r,$id,$d){$a=DB::table('tenant_bank_accounts')->where('id',$id)->lockForUpdate()->first();abort_unless($a,404);abort_unless($a->status==='unverified',409,'Rekening sudah diproses.');
            if($d['action']==='verify'){try{Crypt::decryptString($a->account_number_cipher);}catch(DecryptException){abort(422,'Nomor rekening tidak dapat didekripsi.');}}
            DB::table('tenant_bank_accounts')->where('id',$id)->update(['status'=>$d['action']==='verify'?'verified':'rejected','verified_by'=>$r->user()->id,'updated_at'=>now()]);});
        return redirect()->route('admin.tenant-banks.index')->with('status','Status rekening diperbarui.');
    }
}
