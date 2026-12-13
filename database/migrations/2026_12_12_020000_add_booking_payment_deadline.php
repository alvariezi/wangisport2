<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('orders', function(Blueprint $table){
   $table->timestamp('payment_expires_at')->nullable();
   $table->index(['status','payment_expires_at']);
  });
  Schema::create('booking_reschedules',function(Blueprint $table){
   $table->id(); $table->foreignId('order_id')->constrained()->cascadeOnDelete();
   $table->date('old_date'); $table->date('new_date');
   $table->json('old_slots'); $table->json('new_slots'); $table->timestamps();
  });
 }
 public function down(): void {
  Schema::dropIfExists('booking_reschedules');
  Schema::table('orders',function(Blueprint $table){$table->dropIndex(['status','payment_expires_at']);$table->dropColumn('payment_expires_at');});
 }
};
