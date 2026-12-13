<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

class AdminOperationsController extends Controller
{
    private function customersQuery() { return DB::table('users')->where(fn($q)=>$q->where('role','customer')->orWhereNull('role')); }
    private function ordersQuery() { return DB::table('orders as o')->join('venues as v','v.id','=','o.venue_id')->leftJoin('users as u','u.id','=','o.user_id'); }
    private function fail(string $message): never { throw ValidationException::withMessages(['operation'=>$message]); }
    public function customers(Request $r) {
        $d=$r->validate(['q'=>'nullable|string|max:100','status'=>'nullable|in:active,inactive']);
        $base=$this->customersQuery();
        $stats=['Total customer'=>(clone $base)->count(),'Aktif'=>(clone $base)->where('status','active')->count(),'Nonaktif'=>(clone $base)->where('status','inactive')->count()];
        $rows=$base->when($d['q']??null,fn($q,$s)=>$q->where(fn($x)=>$x->where('name','like','%'.$s.'%')->orWhere('email','like','%'.$s.'%')))->when($d['status']??null,fn($q,$s)=>$q->where('status',$s))->select('id','name','email','phone_e164','status','created_at')->latest('id')->paginate(15)->withQueryString();
        return view('admin.operations.customers',compact('rows','stats'));
    }
    public function customer(int $id) {
        $customer=$this->customersQuery()->where('id',$id)->first(['id','name','email','phone_e164','status','created_at','email_verified_at']); abort_unless($customer,404);
        $rows=$this->ordersQuery()->where('o.user_id',$id)->select('o.id','o.order_number','o.status','o.grand_total_amount','v.name as venue_name')->latest('o.id')->paginate(15);
        return view('admin.operations.customer',compact('customer','rows'));
    }
    public function customerStatus(Request $r,int $id) {
        $d=$r->validate(['status'=>'required|in:active,inactive']);
        DB::transaction(function() use($id,$d){
            $u=$this->customersQuery()->where('id',$id)->lockForUpdate()->first(); abort_unless($u,404);
            $this->customersQuery()->where('id',$id)->update(['status'=>$d['status'],'remember_token'=>null,'updated_at'=>now()]);
            if ($d['status']==='inactive' && config('session.driver')==='database') DB::table(config('session.table','sessions'))->where('user_id',$id)->delete();
        });
        return back()->with('status','Status customer diperbarui.');
    }
    public function bookings(Request $r) {
        $d=$r->validate(['q'=>'nullable|string|max:100','status'=>'nullable|string|max:30','tenant'=>'nullable|integer']);
        $base=DB::table('court_bookings as b')->join('orders as o','o.id','=','b.order_id')->join('tenants as t','t.id','=','b.tenant_id')->join('venues as v','v.id','=','o.venue_id')->leftJoin('users as u','u.id','=','o.user_id');
        $stats=['Total booking'=>(clone $base)->count(),'Pending'=>(clone $base)->where('b.status','pending')->count(),'Selesai'=>(clone $base)->where('b.status','completed')->count()];
        $rows=$base->when($d['q']??null,fn($q,$s)=>$q->where(fn($x)=>$x->where('o.order_number','like','%'.$s.'%')->orWhere('u.name','like','%'.$s.'%')))->when($d['status']??null,fn($q,$s)=>$q->where('b.status',$s))->when($d['tenant']??null,fn($q,$s)=>$q->where('b.tenant_id',$s))->select('b.id','b.booking_date','b.status','b.subtotal_amount','o.order_number','o.customer_snapshot','u.name as customer_name','t.display_name','v.name as venue_name')->latest('b.id')->paginate(15)->withQueryString();
        $items=DB::table('booking_items')->whereIn('court_booking_id',$rows->pluck('id'))->orderBy('start_time_snapshot')->get()->groupBy('court_booking_id');
        $tenants=DB::table('tenants')->orderBy('display_name')->get(['id','display_name']);
        return view('admin.operations.bookings',compact('rows','items','tenants','stats'));
    }
    public function transactions(Request $r) {
        $d=$r->validate(['q'=>'nullable|string|max:100','status'=>'nullable|in:pending,paid,failed,refunded']);
        $base=DB::table('payments as p')->join('orders as o','o.id','=','p.order_id');
        $stats=['Transaksi tercatat'=>(clone $base)->count(),'Pembayaran berhasil'=>(clone $base)->where('p.status','paid')->count()];
        $rows=$base->when($d['q']??null,fn($q,$s)=>$q->where(fn($x)=>$x->where('p.reference','like','%'.$s.'%')->orWhere('o.order_number','like','%'.$s.'%')))->when($d['status']??null,fn($q,$s)=>$q->where('p.status',$s))->select('p.*','o.order_number')->latest('p.id')->paginate(15)->withQueryString();
        return view('admin.operations.transactions',compact('rows','stats'));
    }
    // Hanya order yang pembayaran tercatatnya menutup total, tanpa pengembalian tercatat.
    private function paidBookings() {
        $paid=DB::table('payments')->where(fn($q)=>$q->whereNull('gateway')->orWhere('gateway','!=','midtrans'))->where('status','paid')->groupBy('order_id')->selectRaw('order_id, SUM(amount) as paid_total');
        return DB::table('court_bookings as b')->join('orders as o','o.id','=','b.order_id')->joinSub($paid,'p',fn($j)=>$j->on('p.order_id','=','o.id'))->whereColumn('p.paid_total','o.grand_total_amount')->where('o.grand_total_amount','>',0)->whereIn('o.status',['paid','confirmed','completed'])->whereIn('b.status',['paid','confirmed','completed'])->whereNotExists(fn($q)=>$q->selectRaw('1')->from('payments as refund')->whereColumn('refund.order_id','o.id')->where('refund.status','refunded'));
    }
    public function platformRevenue() {
        $base=$this->paidBookings()->whereNotExists(fn($q)=>$q->selectRaw('1')->from('tenant_commission_dues as d')->whereColumn('d.court_booking_id','b.id')->where('d.status','pending'));
        $stats=['Tagihan komisi belum disetor (Rp)'=>DB::table('tenant_commission_dues')->where('status','pending')->sum('amount'),'Komisi tercatat (Rp)'=>(clone $base)->sum('b.commission_amount'),'Nilai sewa (Rp)'=>(clone $base)->sum('b.subtotal_amount'),'Bagian mitra (Rp)'=>(clone $base)->sum('b.net_amount')];
        $rows=$base->join('tenants as t','t.id','=','b.tenant_id')->select('o.order_number','t.display_name','b.booking_date','b.subtotal_amount','b.commission_rate_snapshot','b.commission_amount','b.net_amount')->latest('b.id')->paginate(15);
        return view('admin.operations.platform-revenue',compact('rows','stats'));
    }
    public function tenantRevenue() {
        $revenue=$this->paidBookings()->groupBy('b.tenant_id')->selectRaw('b.tenant_id, SUM(b.subtotal_amount) as gross, SUM(b.commission_amount) as commission, SUM(b.net_amount) as net');
        $withdrawn=DB::table('withdrawals')->where('status','paid')->groupBy('tenant_id')->selectRaw('tenant_id,SUM(amount) as withdrawn');
        $rows=DB::table('tenants as t')->leftJoinSub($revenue,'r',fn($j)=>$j->on('r.tenant_id','=','t.id'))->leftJoinSub($withdrawn,'w',fn($j)=>$j->on('w.tenant_id','=','t.id'))->leftJoin('tenant_balances as b','b.tenant_id','=','t.id')->select('t.display_name','t.status','r.gross','r.commission','r.net','b.available_amount','b.held_amount','w.withdrawn')->orderBy('t.display_name')->paginate(15);
        $stats=['Saldo tersedia (Rp)'=>DB::table('tenant_balances')->sum('available_amount'),'Saldo tertahan (Rp)'=>DB::table('tenant_balances')->sum('held_amount')];
        return view('admin.operations.tenant-revenue',compact('rows','stats'));
    }
    public function withdrawals(Request $r) {
        $d = $r->validate(['status'=>'nullable|in:pending,approved,rejected,paid','source'=>'nullable|in:all,regular,sandbox']);
        $testing = app()->environment('local','testing') && \Illuminate\Support\Facades\Schema::hasTable('sandbox_withdrawals') && \Illuminate\Support\Facades\Route::has('admin.sandbox-finance.review');
        $source = $d['source'] ?? 'all';
        if (!$testing) $source = 'regular';
        $regular = DB::table('withdrawals as w')->join('tenants as t','t.id','=','w.tenant_id')->leftJoin('users as u','u.id','=','w.reviewed_by')
            ->select('w.id','t.display_name','w.amount','w.status','w.created_at','w.transfer_snapshot','w.transfer_reference','w.rejection_reason','u.name as reviewer')->selectRaw("'regular' as source, NULL as bank_code, NULL as account_last4, NULL as account_holder, NULL as note");
        if ($testing) {
            $sandbox = DB::table('sandbox_withdrawals as w')->join('tenants as t','t.id','=','w.tenant_id')->leftJoin('users as u','u.id','=','w.reviewed_by')->leftJoin('tenant_bank_accounts as a','a.id','=','w.bank_account_id')
                ->select('w.id','t.display_name','w.amount','w.status','w.created_at')->selectRaw('NULL as transfer_snapshot, NULL as transfer_reference, NULL as rejection_reason')->addSelect('u.name as reviewer')->selectRaw("'sandbox' as source")->addSelect('a.bank_code','a.account_last4','a.account_holder','w.note');
            $combined = $source === 'sandbox' ? $sandbox : ($source === 'all' ? $regular->unionAll($sandbox) : $regular);
        } else { $combined = $regular; }
        $rows = DB::query()->fromSub($combined,'requests')->when($d['status']??null,fn($q,$status)=>$q->where('status',$status))->orderByDesc('created_at')->orderByDesc('id')->orderBy('source')->paginate(15)->withQueryString();
        $summarize = function(string $table) { return ['pending'=>DB::table($table)->where('status','pending')->count(),'approved'=>DB::table($table)->where('status','approved')->count(),'paid'=>DB::table($table)->where('status','paid')->sum('amount')]; };
        $regularStats = $summarize('withdrawals');
        $testStats = $testing ? $summarize('sandbox_withdrawals') : null;
        $accounts=DB::table('tenant_bank_accounts as a')->join('tenants as t','t.id','=','a.tenant_id')->join('tenant_balances as b','b.tenant_id','=','t.id')->where('a.status','verified')->where('t.status','active')->whereNull('t.deleted_at')->where('b.available_amount','>',0)->select('a.id','a.bank_code','a.account_last4','t.display_name','b.available_amount')->get();
        $key = (string) Str::uuid();
        return view('admin.operations.withdrawals',compact('rows','accounts','key','testing','source','regularStats','testStats'));
    }
    public function requestWithdrawal(Request $r) {
        $d=$r->validate(['bank_account_id'=>'required|integer','amount'=>'required|integer|min:1|max:999999999999','idempotency_key'=>'required|uuid']);
        DB::transaction(function() use($r,$d){
            $a=DB::table('tenant_bank_accounts')->where('id',$d['bank_account_id'])->lockForUpdate()->first();
            if(!$a || $a->status!=='verified') $this->fail('Rekening tidak terverifikasi.');
            $t=DB::table('tenants')->where('id',$a->tenant_id)->whereNull('deleted_at')->lockForUpdate()->first();
            if(!$t || $t->status!=='active') $this->fail('Mitra tidak aktif.');
            $b=DB::table('tenant_balances')->where('tenant_id',$a->tenant_id)->lockForUpdate()->first();
            if(DB::table('withdrawals')->where('idempotency_key',$d['idempotency_key'])->exists()) $this->fail('Permintaan telah tercatat.');
            if(!$b || $b->available_amount < $d['amount']) $this->fail('Saldo tersedia tidak mencukupi.');
            DB::table('tenant_balances')->where('tenant_id',$a->tenant_id)->update(['available_amount'=>$b->available_amount-$d['amount'],'held_amount'=>$b->held_amount+$d['amount'],'updated_at'=>now()]);
            DB::table('withdrawals')->insert(['tenant_id'=>$a->tenant_id,'bank_account_id'=>$a->id,'requested_by'=>$r->user()->id,'amount'=>$d['amount'],'idempotency_key'=>$d['idempotency_key'],'status'=>'pending','transfer_snapshot'=>json_encode(['bank_code'=>$a->bank_code,'account_last4'=>$a->account_last4,'account_holder'=>$a->account_holder,'account_number_cipher'=>$a->account_number_cipher]),'created_at'=>now(),'updated_at'=>now()]);
        },3);
        return back()->with('status','Permintaan tercatat; saldo ditahan.');
    }
    public function reviewWithdrawal(Request $r,int $id) {
        $d=$r->validate(['action'=>'required|in:approve,reject,paid','reason'=>'required_if:action,reject|nullable|string|max:500','reference'=>'required_if:action,paid|nullable|string|max:150']);
        DB::transaction(function() use($r,$d,$id){
            $w=DB::table('withdrawals')->where('id',$id)->lockForUpdate()->first(); abort_unless($w,404);
            $b=DB::table('tenant_balances')->where('tenant_id',$w->tenant_id)->lockForUpdate()->first();
            if(!$b || $b->held_amount<$w->amount) $this->fail('Saldo tertahan tidak konsisten.');
            $action=$d['action']; $update=['reviewed_by'=>$r->user()->id,'reviewed_at'=>now(),'updated_at'=>now()];
            if($action==='approve' && $w->status==='pending') { $update['status']='approved'; }
            elseif($action==='reject' && $w->status==='pending') {
                $update+=['status'=>'rejected','rejection_reason'=>$d['reason']];
                DB::table('tenant_balances')->where('tenant_id',$w->tenant_id)->update(['available_amount'=>$b->available_amount+$w->amount,'held_amount'=>$b->held_amount-$w->amount,'updated_at'=>now()]);
            } elseif($action==='paid' && $w->status==='approved') {
                if(DB::table('withdrawals')->where('transfer_reference',$d['reference'])->exists()) $this->fail('Referensi transfer sudah dipakai.');
                $update+=['status'=>'paid','transfer_reference'=>$d['reference'],'paid_at'=>now()];
                DB::table('tenant_balances')->where('tenant_id',$w->tenant_id)->update(['held_amount'=>$b->held_amount-$w->amount,'updated_at'=>now()]);
            } else $this->fail('Perubahan status tidak diizinkan.');
            DB::table('withdrawals')->where('id',$id)->update($update);
        },3);
        return back()->with('status','Status pencairan diperbarui.');
    }
}
