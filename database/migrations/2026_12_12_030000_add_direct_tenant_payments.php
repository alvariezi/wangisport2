<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('orders',function(Blueprint $t){$t->text('tenant_transfer_snapshot')->nullable();});
  Schema::create('tenant_commission_dues',function(Blueprint $t){
   $t->id();$t->foreignId('court_booking_id')->unique()->constrained('court_bookings')->restrictOnDelete();
   $t->foreignId('tenant_id')->constrained()->restrictOnDelete();$t->foreignId('payment_id')->unique()->constrained('payments')->restrictOnDelete();
   $t->unsignedBigInteger('amount');$t->string('status',20)->default('pending');$t->string('reference',150)->nullable()->unique();
   $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();$t->timestamp('paid_at')->nullable();$t->timestamps();
  });
 }
 public function down(): void {Schema::dropIfExists('tenant_commission_dues');Schema::table('orders',fn(Blueprint $t)=>$t->dropColumn('tenant_transfer_snapshot'));}
};
