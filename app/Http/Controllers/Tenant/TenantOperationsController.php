<?php
namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Customer\BookingController;
use App\Support\Tenancy\CurrentTenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Carbon\CarbonImmutable;
use App\Support\Booking\BookingLifecycle;

class TenantOperationsController extends Controller
{
    private function tenant(): int { return (int) app(CurrentTenant::class)->get()->id; }
    private function fail(string $message): never { throw ValidationException::withMessages(['operation'=>$message]); }
    private function courts(int $tenant) { return DB::table('courts')->where('tenant_id',$tenant)->orderBy('name'); }
    private function bookings(int $tenant) {
        return DB::table('court_bookings as b')->join('orders as o','o.id','=','b.order_id')->where('b.tenant_id',$tenant)
            ->select('b.*','o.order_number','o.customer_snapshot','o.grand_total_amount','o.status as order_status','o.payment_preference','o.tenant_transfer_snapshot');
    }
    public function profile() {
        $tenant=app(CurrentTenant::class)->get();
        return view('tenant.operations.profile',compact('tenant'));
    }
    public function updateProfile(Request $request) {
        $tenant=$this->tenant();
        abort_unless(DB::table('user_tenant_roles')->where('user_id',$request->user()->id)->where('tenant_id',$tenant)->where('role','owner')->exists(),403);
        $data=$request->validate(['display_name'=>'required|string|max:120','business_phone'=>'nullable|string|max:30','business_address'=>'nullable|string|max:255','business_description'=>'nullable|string|max:2000']);
        DB::table('tenants')->where('id',$tenant)->update($data+['updated_at'=>now()]);
        return back()->with('success','Profil bisnis diperbarui.');
    }
    public function index(Request $request) {
        $tenant=$this->tenant();$filters=$request->validate(['date'=>'nullable|date_format:Y-m-d','status'=>'nullable|in:pending,confirmed,paid,completed,cancelled,expired,failed','court_id'=>'nullable|integer','q'=>'nullable|string|max:100']);
        $courts=$this->courts($tenant)->get();
        $rows=$this->bookings($tenant)->when($filters['date']??null,fn($q,$v)=>$q->where('b.booking_date',$v))->when($filters['status']??null,fn($q,$v)=>$q->where('b.status',$v))->when($filters['q']??null,fn($q,$v)=>$q->where('o.order_number','like','%'.$v.'%'))->when($filters['court_id']??null,fn($q,$v)=>$q->whereExists(fn($s)=>$s->selectRaw('1')->from('booking_items as i')->whereColumn('i.court_booking_id','b.id')->where('i.tenant_id',$tenant)->where('i.court_id',$v)))->orderByDesc('b.booking_date')->orderByDesc('b.id')->paginate(20)->withQueryString();
        return view('tenant.operations.index',compact('rows','courts','filters'));
    }
    public function show(int $id) {
        $tenant=$this->tenant();$booking=$this->bookings($tenant)->where('b.id',$id)->first();abort_unless($booking,404);
        $items=DB::table('booking_items')->where('tenant_id',$tenant)->where('court_booking_id',$id)->orderBy('start_time_snapshot')->get();
        $directTransfer=$booking->tenant_transfer_snapshot ? \App\Support\Booking\TenantTransfer::details($booking) : null;$canVerify=DB::table('user_tenant_roles')->where('tenant_id',$tenant)->where('user_id',auth()->id())->where('role','owner')->exists();return response()->view('tenant.operations.show',compact('booking','items','directTransfer','canVerify'))->header('Cache-Control','private, no-store');
    }
    public function changeStatus(Request $request,int $id) {
        BookingLifecycle::expireDue();
        $tenant=$this->tenant();$data=$request->validate(['action'=>'required|in:confirm,cancel,complete','reason'=>'required_if:action,cancel|nullable|string|max:255']);
        DB::transaction(function() use($tenant,$id,$data){
            $b=DB::table('court_bookings')->where('tenant_id',$tenant)->where('id',$id)->lockForUpdate()->first();abort_unless($b,404);
            $o=DB::table('orders')->where('id',$b->order_id)->lockForUpdate()->first();
            if (!$o || DB::table('court_bookings')->where('order_id',$o->id)->count()!==1) $this->fail('Pesanan gabungan harus diproses Master Admin.');
            $items=DB::table('booking_items')->where('tenant_id',$tenant)->where('court_booking_id',$id)->get();
            if($items->isEmpty()) $this->fail('Rincian booking tidak ditemukan.');
            $last=CarbonImmutable::parse($b->booking_date.' '.$items->max('end_time_snapshot'),'Asia/Jakarta');
            $first=CarbonImmutable::parse($b->booking_date.' '.$items->min('start_time_snapshot'),'Asia/Jakarta');
            if($data['action']==='confirm') {
                BookingLifecycle::guard($o);
                if($b->source==='online' && $o->payment_preference!=='pay_at_venue') $this->fail('Konfirmasi booking hanya untuk bayar di lokasi. Untuk transfer, gunakan tombol Catat Pembayaran Lunas sesuai rekening tujuan.');
                if($b->status!=='pending'||$o->status!=='pending'||!$first->isFuture()) $this->fail('Hanya booking pending yang belum dimulai dapat dikonfirmasi.');$status='confirmed';
            } elseif($data['action']==='cancel') {
                if(!in_array($b->status,['pending','confirmed'],true)||!in_array($o->status,['pending','confirmed'],true)||!$first->isFuture()) $this->fail('Booking tidak dapat dibatalkan melalui menu ini.');
                if(DB::table('payments')->where('order_id',$o->id)->whereNotIn('status',['failed','expired','cancelled'])->exists()) $this->fail('Ada transaksi pembayaran. Hubungi Master Admin untuk penanganan pembayaran/refund.');
                $status='cancelled';
            } else {
                BookingLifecycle::guard($o);
                if($b->source==='online' && $b->status!=='paid' && $o->payment_preference!=='pay_at_venue') $this->fail('Pembayaran online belum tercatat.');
                if(!in_array($b->status,['confirmed','paid'],true)||!in_array($o->status,['confirmed','paid'],true)||$last->isFuture()) $this->fail('Booking hanya dapat diselesaikan setelah jam bermain berakhir dan sudah dikonfirmasi.');$status='completed';
            }
            DB::table('court_bookings')->where('id',$id)->where('tenant_id',$tenant)->update(['status'=>$status,'cancellation_reason'=>$status==='cancelled'?$data['reason']:null,'updated_at'=>now()]);
            DB::table('orders')->where('id',$o->id)->update(['status'=>$status,'updated_at'=>now(),'payment_expires_at'=>($status==='confirmed' && $o->payment_preference!=='pay_at_venue')?$o->payment_expires_at:null]);
        },3);
        return back()->with('success','Status booking diperbarui. Tidak ada perubahan saldo atau pembayaran.');
    }
    public function calendar(Request $request) {
        $tenant=$this->tenant();$data=$request->validate(['date'=>'nullable|date_format:Y-m-d']);$day=CarbonImmutable::parse($data['date']??now('Asia/Jakarta')->toDateString(),'Asia/Jakarta');
        $start=$day->startOfWeek();$end=$start->addDays(6);$days=collect(range(0,6))->map(fn($i)=>$start->addDays($i));
        $courts=$this->courts($tenant)->get();
        $bookings=DB::table('booking_items as i')->join('court_bookings as b','b.id','=','i.court_booking_id')->join('orders as o','o.id','=','b.order_id')->where('i.tenant_id',$tenant)->where('b.tenant_id',$tenant)->whereBetween('b.booking_date',[$start->toDateString(),$end->toDateString()])->whereNotIn('b.status',['cancelled','expired','failed'])->orderBy('i.start_time_snapshot')->get(['i.court_id','i.court_name_snapshot','i.start_time_snapshot','i.end_time_snapshot','b.booking_date','b.id','b.status','o.order_number'])->groupBy('booking_date');
        $blocks=DB::table('court_maintenance_blocks')->where('tenant_id',$tenant)->whereBetween('block_date',[$start->toDateString(),$end->toDateString()])->orderBy('start_time')->get()->groupBy('block_date');
        return view('tenant.operations.calendar',compact('start','end','days','courts','bookings','blocks'));
    }
    public function offline(Request $request) {
        $tenant=$this->tenant();$courts=$this->courts($tenant)->where('is_active',true)->get();
        $data=$request->validate(['date'=>'nullable|date_format:Y-m-d|after_or_equal:'.now('Asia/Jakarta')->toDateString(),'court_id'=>'nullable|integer']);
        $date=$data['date']??now('Asia/Jakarta')->toDateString();$court=$courts->firstWhere('id',$data['court_id']??($courts->first()->id??null));$slots=$court?BookingController::slots($court->id,$date):collect();
        $key=(string)Str::uuid();return view('tenant.operations.offline',compact('courts','court','date','slots','key'));
    }
    public function storeOffline(Request $request) {
        $tenant=$this->tenant();$data=$request->validate(['court_id'=>'required|integer','date'=>'required|date_format:Y-m-d|after_or_equal:'.now('Asia/Jakarta')->toDateString(),'slot_id'=>'required|integer','name'=>'required|string|max:120','phone'=>'nullable|string|max:30','checkout_key'=>'required|uuid']);
        $id=DB::transaction(function() use($tenant,$data){
            $court=$this->courts($tenant)->where('id',$data['court_id'])->lockForUpdate()->first();abort_unless($court&&$court->is_active,404);
            $old=DB::table('orders as o')->join('court_bookings as b','b.order_id','=','o.id')->where('o.checkout_key',$data['checkout_key'])->where('b.tenant_id',$tenant)->where('b.source','offline')->value('b.id');if($old)return $old;
            $slot=BookingController::slots($court->id,$data['date'])->firstWhere('id',$data['slot_id']);if(!$slot||!$slot->available)$this->fail('Slot sudah tidak tersedia. Pilih jadwal lain.');
            $t=DB::table('tenants')->where('id',$tenant)->whereNull('deleted_at')->where('status','active')->first();abort_unless($t && DB::table('venues')->where('id',$t->venue_id)->where('status','active')->exists(),403);
            $now=now();$scheme=DB::table('commission_schemes')->where('tenant_id',$tenant)->where('valid_from','<=',$now)->where(fn($q)=>$q->whereNull('valid_to')->orWhere('valid_to','>',$now))->orderByDesc('valid_from')->first();if(!$scheme)$this->fail('Skema komisi belum tersedia.');
            $price=(int)$slot->base_price;$commission=(int)round($price*(float)$scheme->commission_rate/100);$ts=['created_at'=>$now,'updated_at'=>$now];
            $order=DB::table('orders')->insertGetId($ts+['user_id'=>null,'public_id'=>(string)Str::uuid(),'order_number'=>'WS-'.Str::upper(Str::random(18)),'venue_id'=>$t->venue_id,'checkout_key'=>$data['checkout_key'],'tracking_token_hash'=>random_bytes(32),'status'=>'confirmed','subtotal_amount'=>$price,'grand_total_amount'=>$price,'placed_at'=>$now,'customer_snapshot'=>json_encode(['name'=>$data['name'],'phone'=>$data['phone']??null],JSON_THROW_ON_ERROR)]);
            $booking=DB::table('court_bookings')->insertGetId($ts+['order_id'=>$order,'tenant_id'=>$tenant,'commission_id'=>$scheme->id,'status'=>'confirmed','source'=>'offline','booking_date'=>$data['date'],'commission_rate_snapshot'=>$scheme->commission_rate,'subtotal_amount'=>$price,'commission_amount'=>$commission,'net_amount'=>$price-$commission]);
            DB::table('booking_items')->insert($ts+['tenant_id'=>$tenant,'court_booking_id'=>$booking,'court_id'=>$court->id,'timeslot_id'=>$slot->id,'court_name_snapshot'=>$court->name,'start_time_snapshot'=>$slot->start_time,'end_time_snapshot'=>$slot->end_time,'price_snapshot'=>$price]);return $booking;
        },3);return redirect()->route('tenant.operations.show',$id)->with('success','Booking offline dicatat. Pembayaran belum tercatat.');
    }
    public function maintenance() {
        $tenant=$this->tenant();$courts=$this->courts($tenant)->get();$blocks=DB::table('court_maintenance_blocks as m')->join('courts as c','c.id','=','m.court_id')->where('m.tenant_id',$tenant)->where('c.tenant_id',$tenant)->select('m.*','c.name as court_name')->orderByDesc('m.block_date')->paginate(20);
        return view('tenant.operations.maintenance',compact('courts','blocks'));
    }
    public function block(Request $request) {
        BookingLifecycle::expireDue();
        $tenant=$this->tenant();$data=$request->validate(['court_id'=>'required|integer','block_date'=>'required|date_format:Y-m-d|after_or_equal:'.now('Asia/Jakarta')->toDateString(),'start_time'=>'required|date_format:H:i','end_time'=>'required|date_format:H:i|after:start_time','reason'=>'required|string|max:255']);
        DB::transaction(function() use($tenant,$data){
            $court=$this->courts($tenant)->where('id',$data['court_id'])->lockForUpdate()->first();abort_unless($court,404);
            if(!CarbonImmutable::parse($data['block_date'].' '.$data['start_time'],'Asia/Jakarta')->isFuture())$this->fail('Jam mulai harus di masa depan.');
            if(DB::table('booking_items as i')->join('court_bookings as b','b.id','=','i.court_booking_id')->where('i.court_id',$court->id)->where('b.booking_date',$data['block_date'])->whereNotIn('b.status',['cancelled','expired','failed'])->where('i.start_time_snapshot','<',$data['end_time'])->where('i.end_time_snapshot','>',$data['start_time'])->exists())$this->fail('Sudah ada booking pada jam tersebut.');
            if(DB::table('court_maintenance_blocks')->where('court_id',$court->id)->where('block_date',$data['block_date'])->where('start_time','<',$data['end_time'])->where('end_time','>',$data['start_time'])->exists())$this->fail('Jadwal maintenance bertumpang tindih.');
            DB::table('court_maintenance_blocks')->insert($data+['tenant_id'=>$tenant,'created_at'=>now(),'updated_at'=>now()]);
        },3);return back()->with('success','Jadwal maintenance diblokir.');
    }
    public function unblock(int $id) {
        $tenant=$this->tenant();DB::transaction(function() use($tenant,$id){$block=DB::table('court_maintenance_blocks')->where('tenant_id',$tenant)->where('id',$id)->first();abort_unless($block,404);abort_unless($this->courts($tenant)->where('id',$block->court_id)->lockForUpdate()->first(),404);DB::table('court_maintenance_blocks')->where('tenant_id',$tenant)->where('id',$id)->delete();},3);return back()->with('success','Blokir dilepas.');
    }
}
