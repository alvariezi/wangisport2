<?php
namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Carbon\CarbonImmutable;
use App\Support\Booking\BookingLifecycle;

class BookingController extends Controller
{
    public static function slots(int $court, string $date, ?int $excludeBooking = null)
    {
        BookingLifecycle::expireDue($court,$date);
        $day = CarbonImmutable::parse($date, 'Asia/Jakarta');
        return DB::table('timeslots as s')->where('s.court_id', $court)
            ->where('s.is_available', true)->where('s.day_of_week', $day->dayOfWeekIso)
            ->orderBy('s.start_time')->get()->map(function ($slot) use ($date, $court, $excludeBooking) {
                $slot->available = CarbonImmutable::parse($date.' '.$slot->start_time, 'Asia/Jakarta')->isFuture()
                    && !DB::table('booking_items as i')->join('court_bookings as b', 'b.id', '=', 'i.court_booking_id')
                    ->where('i.court_id', $court)->where('b.booking_date', $date)
                    ->when($excludeBooking!==null,fn($q)=>$q->where('b.id','!=',$excludeBooking))
                    ->whereNotIn('b.status', ['cancelled','expired','failed'])
                    ->where('i.start_time_snapshot', '<', $slot->end_time)
                    ->where('i.end_time_snapshot', '>', $slot->start_time)->exists()
                    && !DB::table('court_maintenance_blocks')->where('court_id',$court)->where('block_date',$date)
                    ->where('start_time','<',$slot->end_time)->where('end_time','>',$slot->start_time)->exists();
                return $slot;
            });
    }

    public function process(Request $request)
    {
        abort_unless($request->user()->hasRole('customer'), 403);
        $data = $request->validate([
            'court_id'=>'required|integer', 'date'=>'required|date_format:Y-m-d|after_or_equal:'.now('Asia/Jakarta')->toDateString(),
            'slot_ids'=>'required|array|min:1|max:24', 'slot_ids.*'=>'required|integer|distinct', 'checkout_key'=>'required|uuid',
        ]);
        $number = DB::transaction(function () use ($request, $data) {
            $court = DB::table('courts')->where('id', $data['court_id'])->lockForUpdate()->first();
            abort_unless($court && $court->is_active, 404);
            $existing = DB::table('orders')->where('checkout_key', $data['checkout_key'])->first();
            if ($existing) {
                abort_unless((int)$existing->user_id === (int)$request->user()->id, 403);
                return $existing->order_number;
            }
            $tenant = DB::table('tenants')->where('id', $court->tenant_id)->whereNull('deleted_at')->where('status','active')->where(fn($q)=>$q->whereNull('approval_status')->orWhere('approval_status','approved'))->first();
            abort_unless($tenant && DB::table('venues')->where('id',$tenant->venue_id)->where('status','active')->exists(),404);
            $slots = self::slots($court->id, $data['date'])->whereIn('id', $data['slot_ids'])->values();
            if ($slots->count() !== count($data['slot_ids']) || $slots->contains(fn($s)=>!$s->available)) throw ValidationException::withMessages(['slot_ids'=>'Jadwal tidak lagi tersedia. Silakan pilih jam lain.']);
            for ($i=1; $i<$slots->count(); $i++) {
                if ($slots[$i]->start_time < $slots[$i-1]->end_time) throw ValidationException::withMessages(['slot_ids'=>'Slot yang dipilih saling bertumpang tindih.']);
            }
            $now = now();
            $scheme = DB::table('commission_schemes')->where('tenant_id',$tenant->id)->where('valid_from','<=',$now)
                ->where(fn($q)=>$q->whereNull('valid_to')->orWhere('valid_to','>',$now))->orderByDesc('valid_from')->first();
            if (!$scheme) throw ValidationException::withMessages(['slot_id'=>'Skema komisi mitra belum tersedia. Hubungi pengelola.']);
            $price = (int)$slots->sum('base_price');
            $commission = (int)round($price * (float)$scheme->commission_rate / 100);
            $number = 'WS-'.Str::upper(Str::random(18));
            $timestamps = ['created_at'=>$now,'updated_at'=>$now];
            $order = DB::table('orders')->insertGetId($timestamps + [
                'user_id'=>$request->user()->id,'public_id'=>(string)Str::uuid(),'order_number'=>$number,
                'venue_id'=>$tenant->venue_id,'checkout_key'=>$data['checkout_key'],'tracking_token_hash'=>random_bytes(32),
                'payment_expires_at'=>BookingLifecycle::deadline($data['date'],$slots->first()->start_time),'status'=>'pending','subtotal_amount'=>$price,'grand_total_amount'=>$price,'placed_at'=>$now,
                'customer_snapshot'=>json_encode(['name'=>$request->user()->name,'email'=>$request->user()->email]),
            ]);
            $booking = DB::table('court_bookings')->insertGetId($timestamps + [
                'order_id'=>$order,'tenant_id'=>$tenant->id,'commission_id'=>$scheme->id,'status'=>'pending',
                'booking_date'=>$data['date'],'commission_rate_snapshot'=>$scheme->commission_rate,
                'subtotal_amount'=>$price,'commission_amount'=>$commission,'net_amount'=>$price-$commission,
            ]);
            foreach ($slots as $slot) DB::table('booking_items')->insert($timestamps + [
                'tenant_id'=>$tenant->id,'court_booking_id'=>$booking,'court_id'=>$court->id,'timeslot_id'=>$slot->id,
                'court_name_snapshot'=>$court->name,'start_time_snapshot'=>$slot->start_time,'end_time_snapshot'=>$slot->end_time,'price_snapshot'=>(int)$slot->base_price,
            ]);
            return $number;
        }, 3);
        return redirect()->route('customer.extra.checkout',$number)->with('success','Pesanan berhasil dibuat.');
    }

    private function orders(Request $request)
    {
        abort_unless($request->user()->hasRole('customer'),403);
        BookingLifecycle::expireDue(user:$request->user()->id);
        return DB::table('orders as o')->join('venues as v','v.id','=','o.venue_id')
            ->where('o.user_id',$request->user()->id)->select('o.*','v.name as venue_name');
    }
    public function index(Request $request)
    {
        $orders = $this->orders($request)->orderByDesc('o.id')->paginate(10);
        return view('customer.orders.index',compact('orders'));
    }
    public function show(Request $request, string $orderNumber)
    {
        $order = $this->orders($request)->where('o.order_number',$orderNumber)->first();
        abort_unless($order,404);
        $items = DB::table('booking_items as i')->join('court_bookings as b','b.id','=','i.court_booking_id')
            ->where('b.order_id',$order->id)->get(['i.*','b.booking_date','b.status as booking_status','b.cancellation_reason']);
        $paymentQuery = DB::table('payments')->where('order_id',$order->id);
        $paidQuery = (clone $paymentQuery)->where('status','paid');
        $payment = (int)$paidQuery->sum('amount') === (int)$order->grand_total_amount && $order->grand_total_amount > 0 && !(clone $paymentQuery)->where('status','refunded')->exists() && in_array($order->status,['paid','confirmed','completed'],true) ? $paidQuery->first() : null;
        $reviews = DB::table('court_reviews')->where('order_id',$order->id)->pluck('court_id')->all();
        return view('customer.orders.show',compact('order','items','payment','reviews'));
    }
}
