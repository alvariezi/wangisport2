<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('sandbox_wallets',function(Blueprint $t){$t->foreignId('tenant_id')->primary()->constrained()->restrictOnDelete();$t->bigInteger('available')->default(0);$t->unsignedBigInteger('held')->default(0);$t->timestamps();});
  Schema::create('sandbox_settlements',function(Blueprint $t){$t->id();$t->foreignId('payment_id')->unique()->constrained()->restrictOnDelete();$t->foreignId('tenant_id')->constrained()->restrictOnDelete();$t->unsignedBigInteger('gross');$t->unsignedBigInteger('commission');$t->unsignedBigInteger('net');$t->string('state',30)->default('credited');$t->timestamps();});
  Schema::create('sandbox_withdrawals',function(Blueprint $t){$t->id();$t->foreignId('tenant_id')->constrained()->restrictOnDelete();$t->foreignId('bank_account_id')->constrained('tenant_bank_accounts')->restrictOnDelete();$t->foreignId('requested_by')->constrained('users')->restrictOnDelete();$t->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();$t->uuid('request_key')->unique();$t->unsignedBigInteger('amount');$t->string('status',20)->default('pending');$t->string('note',500)->nullable();$t->timestamps();});
  Schema::create('sandbox_refund_requests',function(Blueprint $t){$t->id();$t->foreignId('payment_id')->unique()->constrained()->restrictOnDelete();$t->foreignId('requested_by')->constrained('users')->restrictOnDelete();$t->string('reason',255);$t->string('status',30)->default('requested');$t->timestamps();});
  Schema::create('sandbox_wallet_entries',function(Blueprint $t){$t->id();$t->foreignId('tenant_id')->constrained()->restrictOnDelete();$t->string('event_key',100)->unique();$t->string('kind',40);$t->bigInteger('available_delta');$t->bigInteger('held_delta');$t->bigInteger('available_after');$t->unsignedBigInteger('held_after');$t->timestamps();});
 }
 public function down():void {foreach(['sandbox_wallet_entries','sandbox_refund_requests','sandbox_withdrawals','sandbox_settlements','sandbox_wallets'] as $table)Schema::dropIfExists($table);}
};
