<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {Schema::table('payments',function(Blueprint $t){
  $t->string('gateway',20)->nullable();
  $t->string('gateway_state',40)->nullable();
  $t->string('gateway_transaction_id',100)->nullable()->unique();
  $t->text('gateway_checkout_url')->nullable();
  $t->timestamp('gateway_checked_at')->nullable();
  $t->index(['gateway','status','gateway_checked_at'],'payments_gateway_sync_idx');
 });}
 public function down(): void {Schema::table('payments',function(Blueprint $t){$t->dropIndex('payments_gateway_sync_idx');$t->dropUnique(['gateway_transaction_id']);$t->dropColumn(['gateway','gateway_state','gateway_transaction_id','gateway_checkout_url','gateway_checked_at']);});}
};
