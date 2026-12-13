<?php
namespace App\Support\Booking;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;
class TenantTransfer {
 public static function accounts($order) {
  $bs=DB::table('court_bookings')->where('order_id',$order->id)->get();
  if($bs->count()!==1||$bs->first()->source!=='online')return collect();
  return DB::table('tenant_bank_accounts')->where('tenant_id',$bs->first()->tenant_id)->where('status','verified')->orderByDesc('is_primary')->orderBy('id')->get(['id','bank_code','account_holder','account_last4']);
 }
 public static function snapshot($order,int $id): string {
  $bs=DB::table('court_bookings')->where('order_id',$order->id)->get();
  if($bs->count()!==1||$bs->first()->source!=='online')throw ValidationException::withMessages(['method'=>'Pesanan tidak mendukung transfer langsung.']);
  $a=DB::table('tenant_bank_accounts')->where('id',$id)->where('tenant_id',$bs->first()->tenant_id)->where('status','verified')->lockForUpdate()->first();
  if(!$a)throw ValidationException::withMessages(['bank_account_id'=>'Pilih rekening mitra yang terverifikasi.']);
  return Crypt::encryptString(json_encode(['id'=>$a->id,'tenant_id'=>$a->tenant_id,'bank'=>$a->bank_code,'holder'=>$a->account_holder,'number'=>Crypt::decryptString($a->account_number_cipher)],JSON_THROW_ON_ERROR));
 }
 public static function details($order): ?array {return $order->tenant_transfer_snapshot?json_decode(Crypt::decryptString($order->tenant_transfer_snapshot),true,512,JSON_THROW_ON_ERROR):null;}
}
