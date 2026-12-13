<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('payments', function(Blueprint $t){
   $t->id(); $t->foreignId('order_id')->constrained()->restrictOnDelete();
   $t->string('reference',150)->unique(); $t->string('method',40); $t->unsignedBigInteger('amount');
   $t->string('status',20)->default('pending'); $t->timestamp('paid_at')->nullable(); $t->timestamps();
   $t->index(['order_id','status']);
  });
  Schema::create('withdrawals', function(Blueprint $t){
   $t->id(); $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
   $t->foreignId('bank_account_id')->constrained('tenant_bank_accounts')->restrictOnDelete();
   $t->foreignId('requested_by')->constrained('users')->restrictOnDelete();
   $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
   $t->uuid('idempotency_key')->unique(); $t->unsignedBigInteger('amount'); $t->string('status',20)->default('pending');
   $t->json('transfer_snapshot'); $t->string('transfer_reference',150)->nullable()->unique();
   $t->string('rejection_reason',500)->nullable(); $t->timestamp('reviewed_at')->nullable(); $t->timestamp('paid_at')->nullable(); $t->timestamps();
  });
 }
 public function down(): void {Schema::dropIfExists('withdrawals'); Schema::dropIfExists('payments');}
};
