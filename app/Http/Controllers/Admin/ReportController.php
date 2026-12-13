<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\CarbonImmutable;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Dompdf\Dompdf;

class ReportController extends Controller
{
    private function period(Request $request): array
    {
        $d = $request->validate(['from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d']);
        $from = CarbonImmutable::parse($d['from'] ?? now()->startOfMonth()->toDateString());
        $to = CarbonImmutable::parse($d['to'] ?? now()->toDateString());
        if ($to->lt($from) || $from->diffInDays($to)>366) {
            throw \Illuminate\Validation\ValidationException::withMessages(['to'=>'Rentang tanggal harus berurutan dan maksimal 367 hari.']);
        }
        return [$from,$to];
    }
    private function report(Request $request): array
    {
        [$from,$to]=$this->period($request);
        $p=DB::table('payments')->where(fn($q)=>$q->whereNull('gateway')->orWhere('gateway','!=','midtrans'))->groupBy('order_id')->selectRaw("order_id, SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END) as paid, SUM(CASE WHEN status = 'refunded' THEN amount ELSE 0 END) as refunded");
        $base=DB::table('orders as o')->join('venues as v','v.id','=','o.venue_id')->leftJoin('users as u','u.id','=','o.user_id')->leftJoinSub($p,'p',fn($j)=>$j->on('p.order_id','=','o.id'))->whereNotExists(fn($q)=>$q->selectRaw('1')->from('payments as test')->whereColumn('test.order_id','o.id')->where('test.gateway','midtrans'))->where('o.created_at','>=',$from)->where('o.created_at','<',$to->addDay());
        $stats=['Jumlah pesanan'=>(clone $base)->count(),'Nilai pesanan (Rp)'=>(clone $base)->sum('o.grand_total_amount'),'Pembayaran berstatus paid (Rp)'=>(clone $base)->sum('p.paid'),'Pembayaran berstatus refunded (Rp)'=>(clone $base)->sum('p.refunded')];
        $query=$base->select('o.id','o.order_number','o.created_at','o.status','v.name as venue','u.name as customer','o.grand_total_amount')->selectRaw('COALESCE(p.paid,0) as paid, COALESCE(p.refunded,0) as refunded')->orderByDesc('o.id');
        return [$query,$stats,$from->toDateString(),$to->toDateString()];
    }
    public function index(Request $request)
    {
        [$query,$stats,$from,$to]=$this->report($request);
        $rows=$query->paginate(20)->withQueryString();
        return view('admin.reports.index',compact('rows','stats','from','to'));
    }
    public function chart(Request $request)
    {
        [$from,$to]=$this->period($request);
        $paid=DB::table('payments')->where(fn($q)=>$q->whereNull('gateway')->orWhere('gateway','!=','midtrans'))->where('status','paid')->groupBy('order_id')->selectRaw('order_id, SUM(amount) as total, MAX(paid_at) as last_paid, COUNT(*) as payment_count, COUNT(paid_at) as dated_count');
        $values=DB::table('court_bookings as b')->join('orders as o','o.id','=','b.order_id')->joinSub($paid,'p',fn($j)=>$j->on('p.order_id','=','o.id'))->whereColumn('p.total','o.grand_total_amount')->whereColumn('p.payment_count','p.dated_count')->where('o.grand_total_amount','>',0)->whereIn('o.status',['paid','confirmed','completed'])->whereIn('b.status',['paid','confirmed','completed'])->whereNotExists(fn($q)=>$q->selectRaw('1')->from('payments as r')->whereColumn('r.order_id','o.id')->where('r.status','refunded'))->whereNotExists(fn($q)=>$q->selectRaw('1')->from('tenant_commission_dues as d')->whereColumn('d.court_booking_id','b.id'))->where('p.last_paid','>=',$from)->where('p.last_paid','<',$to->addDay())->selectRaw('DATE(p.last_paid) as day, SUM(b.commission_amount) as total')->groupByRaw('DATE(p.last_paid)')->pluck('total','day');
        $settled=DB::table('tenant_commission_dues')->where('status','paid')->where('paid_at','>=',$from)->where('paid_at','<',$to->addDay())->selectRaw('DATE(paid_at) as day, SUM(amount) as total')->groupByRaw('DATE(paid_at)')->pluck('total','day');
        $series=[]; for($day=$from;$day->lte($to);$day=$day->addDay()) $series[$day->toDateString()]=(int)($values[$day->toDateString()]??0)+(int)($settled[$day->toDateString()]??0);
        $total=array_sum($series); $max=max(1,max($series)); $from=$from->toDateString(); $to=$to->toDateString();
        return view('admin.reports.chart',compact('series','total','max','from','to'));
    }
    public function export(Request $request,string $format)
    {
        abort_unless(in_array($format,['xlsx','pdf'],true),404);
        [$query,$stats,$from,$to]=$this->report($request);
        $limit=$format==='pdf'?1000:10000;
        $rows=$query->limit($limit+1)->get();
        if($rows->count()>$limit) throw \Illuminate\Validation\ValidationException::withMessages(['from'=>'Terlalu banyak baris untuk ekspor. Persempit rentang tanggal.']);
        if($format==='pdf') {
            abort_unless(class_exists(Dompdf::class),503,'Pasang dompdf/dompdf sesuai petunjuk.');
            $pdf=new Dompdf(['isRemoteEnabled'=>false]); $pdf->loadHtml(view('admin.reports.pdf',compact('rows','stats','from','to'))->render()); $pdf->setPaper('A4','landscape'); $pdf->render();
            return response($pdf->output(),200,['Content-Type'=>'application/pdf','Content-Disposition'=>'attachment; filename="laporan-wangisport.pdf"']);
        }
        abort_unless(class_exists(Spreadsheet::class),503,'Pasang phpoffice/phpspreadsheet sesuai petunjuk.');
        $book=new Spreadsheet(); $sheet=$book->getActiveSheet(); $sheet->setTitle('Transaksi');
        $sheet->fromArray(['Nomor','Tanggal dibuat','Customer','Venue','Status','Nilai pesanan (Rp)','Paid (Rp)','Refunded (Rp)'],null,'A1');
        $i=2; foreach($rows as $r) {
            foreach(['A'=>$r->order_number,'B'=>$r->created_at,'C'=>$r->customer??'-','D'=>$r->venue,'E'=>$r->status] as $col=>$value) $sheet->setCellValueExplicit($col.$i,(string)$value,DataType::TYPE_STRING);
            $sheet->fromArray([(int)$r->grand_total_amount,(int)$r->paid,(int)$r->refunded],null,'F'.$i); $i++;
        }
        $sheet->getStyle('A1:H1')->getFont()->setBold(true); $sheet->freezePane('A2'); $sheet->setAutoFilter('A1:H'.max(1,$i-1));
        foreach(range('A','H') as $col) $sheet->getColumnDimension($col)->setWidth(in_array($col,['C','D'])?32:23);
        $summary=$book->createSheet(); $summary->setTitle('Ringkasan'); $summary->fromArray(['Periode',$from,$to],null,'A1'); $i=3; foreach($stats as $label=>$value) $summary->fromArray([$label,(int)$value],null,'A'.$i++); $summary->getColumnDimension('A')->setWidth(45); $book->setActiveSheetIndex(0);
        return response()->streamDownload(function() use($book){(new Xlsx($book))->save('php://output');$book->disconnectWorksheets();},'laporan-wangisport.xlsx',['Content-Type'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
