<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('tenants', function(Blueprint $t){$t->string('business_phone',30)->nullable();$t->string('business_address',255)->nullable();$t->text('business_description')->nullable();});
  Schema::create('court_maintenance_blocks',function(Blueprint $t){$t->id();$t->foreignId('tenant_id')->constrained()->restrictOnDelete();$t->unsignedBigInteger('court_id');$t->foreign(['tenant_id','court_id'])->references(['tenant_id','id'])->on('courts')->restrictOnDelete();$t->date('block_date');$t->time('start_time');$t->time('end_time');$t->string('reason',255);$t->timestamps();$t->index(['court_id','block_date']);});
  Schema::table('court_bookings',function(Blueprint $t){$t->string('source',20)->default('online');$t->string('cancellation_reason',255)->nullable();});
 }
 public function down(): void {Schema::table('court_bookings',fn(Blueprint $t)=>$t->dropColumn(['source','cancellation_reason']));Schema::dropIfExists('court_maintenance_blocks');Schema::table('tenants',fn(Blueprint $t)=>$t->dropColumn(['business_phone','business_address','business_description']));}
};
