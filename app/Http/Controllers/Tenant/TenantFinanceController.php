<?php
namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Support\Tenancy\CurrentTenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Carbon\CarbonImmutable;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Dompdf\Dompdf;

class TenantFinanceController extends Controller
{
    private function tenant(Request $r): int
    {
        $id=(int)app(CurrentTenant::class)->get()->id;
        abort_unless(DB::table('user_tenant_roles')->where('tenant_id',$id)->where('user_id',$r->user()->id)->where('role','owner')->exists(),403,'Menu keuangan khusus pemilik mitra.');
        return $id;
    }
    private function fail(string $msg): never { throw ValidationException::withMessages(['finance'=>$msg]); }
    private function period(Request $r): array
    {
        $d=$r->validate(['from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d']);
        $from=CarbonImmutable::parse($d['from']??now('Asia/Jakarta')->startOfMonth()->toDateString(),'Asia/Jakarta');
        $to=CarbonImmutable::parse($d['to']??now('Asia/Jakarta')->toDateString(),'Asia/Jakarta');
        if($to->lt($from)||$from->diffInDays($to)>366) $this->fail('Rentang tanggal maksimal 367 hari dan harus berurutan.');
        return [$from,$to];
    }
    // Aggregate payments once per order; report only the tenant's own booking amounts.
    private function bookings(int $id,bool $includeSandbox=true)
    {
        $p=DB::table('payments')->when(!$includeSandbox,fn($query)=>$query->where(fn($q)=>$q->whereNull('gateway')->orWhere('gateway','!=','midtrans')))->groupBy('order_id')->selectRaw("order_id, SUM(CASE WHEN status='paid' THEN amount ELSE 0 END) as paid_total, SUM(CASE WHEN status='refunded' THEN 1 ELSE 0 END) as refunds, MAX(CASE WHEN status='paid' THEN paid_at END) as last_paid, SUM(CASE WHEN status='paid' AND paid_at IS NULL THEN 1 ELSE 0 END) as undated");
        return DB::table('court_bookings as b')->join('orders as o','o.id','=','b.order_id')->leftJoinSub($p,'p',fn($j)=>$j->on('p.order_id','=','o.id'))->where('b.tenant_id',$id);
    }
    private function paid(int $id)
    {
        return $this->bookings($id,false)->where('b.source','online')->whereColumn('p.paid_total','o.grand_total_amount')->where('o.grand_total_amount','>',0)->where('p.refunds',0)->where('p.undated',0)->whereIn('o.status',['paid','confirmed','completed'])->whereIn('b.status',['paid','confirmed','completed']);
    }
    public function transactions(Request $r)
    {
        $id=$this->tenant($r); [$from,$to]=$this->period($r);
        $rows=$this->bookings($id)->whereBetween('b.booking_date',[$from->toDateString(),$to->toDateString()])->select('b.id','b.booking_date','b.source','b.status','b.subtotal_amount','o.order_number')->selectRaw("CASE WHEN b.source='offline' THEN 'offline' WHEN COALESCE(p.refunds,0)>0 THEN 'refund tercatat' WHEN p.paid_total=o.grand_total_amount AND o.grand_total_amount>0 THEN 'lunas tercatat' WHEN COALESCE(p.paid_total,0)>0 THEN 'periksa pembayaran' ELSE 'belum lunas' END as payment_status")->orderByDesc('b.booking_date')->orderByDesc('b.id')->paginate(20)->withQueryString();
        return view('tenant.finance.transactions',['rows'=>$rows,'from'=>$from->toDateString(),'to'=>$to->toDateString()]);
    }
    private function report(Request $r): array
    {
        $id=$this->tenant($r); [$from,$to]=$this->period($r);
        // Payment timestamps use the same database convention as the existing admin chart.
        $q=$this->paid($id)->where('p.last_paid','>=',$from->toDateString())->where('p.last_paid','<',$to->addDay()->toDateString());
        $stats=['Jumlah booking'=>(clone $q)->count(),'Pendapatan kotor (Rp)'=>(clone $q)->sum('b.subtotal_amount'),'Komisi (Rp)'=>(clone $q)->sum('b.commission_amount'),'Pendapatan bersih (Rp)'=>(clone $q)->sum('b.net_amount')];
        return [$q->select('o.order_number','b.booking_date','p.last_paid','b.subtotal_amount','b.commission_amount','b.net_amount')->orderByDesc('p.last_paid')->orderByDesc('b.id'),$stats,$from->toDateString(),$to->toDateString()];
    }
    public function revenue(Request $r)
    {
        [$q,$stats,$from,$to]=$this->report($r); $rows=$q->paginate(20)->withQueryString();
        return view('tenant.finance.revenue',compact('rows','stats','from','to'));
    }
    public function wallet(Request $r)
    {
        $id=$this->tenant($r); $balance=DB::table('tenant_balances')->where('tenant_id',$id)->first();
        $accounts=DB::table('tenant_bank_accounts')->where('tenant_id',$id)->get(['id','bank_code','account_last4','account_holder','status']);
        $rows=DB::table('withdrawals')->where('tenant_id',$id)->latest('id')->paginate(15);
        $withdrawn=DB::table('withdrawals')->where('tenant_id',$id)->where('status','paid')->sum('amount'); $key=(string)Str::uuid();
        return view('tenant.finance.wallet',compact('balance','accounts','rows','withdrawn','key'));
    }
    public function bank(Request $r)
    {
        $id=$this->tenant($r); $d=$r->validate(['bank_code'=>'required|string|max:20','account_holder'=>'required|string|max:120','account_number'=>'required|digits_between:6,30']);
        DB::table('tenant_bank_accounts')->insert(['tenant_id'=>$id,'bank_code'=>$d['bank_code'],'account_holder'=>$d['account_holder'],'account_number_cipher'=>Crypt::encryptString($d['account_number']),'account_last4'=>substr($d['account_number'],-4),'status'=>'unverified','is_primary'=>false,'created_at'=>now(),'updated_at'=>now()]);
        return back()->with('success','Rekening diajukan. Tunggu verifikasi Master Admin.');
    }
    public function withdraw(Request $r)
    {
        $id=$this->tenant($r);$d=$r->validate(['bank_account_id'=>'required|integer','amount'=>'required|integer|min:1|max:999999999999','idempotency_key'=>'required|uuid']);
        DB::transaction(function()use($id,$d,$r){
            // Same lock order as existing admin withdrawal creation.
            $a=DB::table('tenant_bank_accounts')->where('tenant_id',$id)->where('id',$d['bank_account_id'])->lockForUpdate()->first();
            if(!$a||$a->status!=='verified') $this->fail('Rekening belum terverifikasi.');
            $t=DB::table('tenants')->where('id',$id)->whereNull('deleted_at')->lockForUpdate()->first();
            if(!$t||$t->status!=='active') $this->fail('Mitra tidak aktif.');
            $b=DB::table('tenant_balances')->where('tenant_id',$id)->lockForUpdate()->first();
            if(DB::table('withdrawals')->where('idempotency_key',$d['idempotency_key'])->exists()) $this->fail('Permintaan sudah tercatat.');
            if(!$b||$b->available_amount<$d['amount']) $this->fail('Saldo tersedia tidak mencukupi.');
            DB::table('tenant_balances')->where('tenant_id',$id)->update(['available_amount'=>$b->available_amount-$d['amount'],'held_amount'=>$b->held_amount+$d['amount'],'updated_at'=>now()]);
            DB::table('withdrawals')->insert(['tenant_id'=>$id,'bank_account_id'=>$a->id,'requested_by'=>$r->user()->id,'amount'=>$d['amount'],'idempotency_key'=>$d['idempotency_key'],'status'=>'pending','transfer_snapshot'=>json_encode(['bank_code'=>$a->bank_code,'account_last4'=>$a->account_last4,'account_holder'=>$a->account_holder,'account_number_cipher'=>$a->account_number_cipher]),'created_at'=>now(),'updated_at'=>now()]);
        },3);
        return back()->with('success','Pengajuan dikirim. Saldo ditahan hingga diproses admin.');
    }
    public function export(Request $r,string $format)
    {
        abort_unless(in_array($format,['xlsx','pdf'],true),404);
        [$q,$stats,$from,$to]=$this->report($r);$limit=$format==='pdf'?1000:10000;$rows=$q->limit($limit+1)->get();
        if($rows->count()>$limit)$this->fail('Persempit periode ekspor.');
        if($format==='pdf'){
            abort_unless(class_exists(Dompdf::class),503,'Pasang dompdf/dompdf.');
            $pdf=new Dompdf(['isRemoteEnabled'=>false]);$pdf->loadHtml(view('tenant.finance.pdf',compact('rows','stats','from','to'))->render());$pdf->setPaper('A4','landscape');$pdf->render();
            return response($pdf->output(),200,['Content-Type'=>'application/pdf','Content-Disposition'=>'attachment; filename="pendapatan-tenant.pdf"','Cache-Control'=>'no-store']);
        }
        abort_unless(class_exists(Spreadsheet::class),503,'Pasang phpoffice/phpspreadsheet.');
        $book=new Spreadsheet();$s=$book->getActiveSheet();$s->setTitle('Pendapatan');$s->fromArray(['Pesanan','Tanggal bermain','Pembayaran terakhir','Kotor (Rp)','Komisi (Rp)','Bersih (Rp)'],null,'A1');$i=2;
        foreach($rows as $row){foreach(['A'=>$row->order_number,'B'=>$row->booking_date,'C'=>$row->last_paid] as $c=>$v)$s->setCellValueExplicit($c.$i,(string)$v,DataType::TYPE_STRING);$s->fromArray([(int)$row->subtotal_amount,(int)$row->commission_amount,(int)$row->net_amount],null,'D'.$i++);}
        $s->getStyle('A1:F1')->getFont()->setBold(true);$s->freezePane('A2');foreach(range('A','F') as $c)$s->getColumnDimension($c)->setWidth(26);
        $summary=$book->createSheet();$summary->setTitle('Ringkasan');$summary->fromArray(['Periode',$from,$to],null,'A1');$i=3;foreach($stats as $label=>$v)$summary->fromArray([$label,(int)$v],null,'A'.$i++);$summary->getColumnDimension('A')->setWidth(32);$book->setActiveSheetIndex(0);
        return response()->streamDownload(function()use($book){(new Xlsx($book))->save('php://output');$book->disconnectWorksheets();},'pendapatan-tenant.xlsx',['Content-Type'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet','Cache-Control'=>'no-store']);
    }
}
