<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('orders',function(Blueprint $t){$t->string('payment_preference',40)->nullable();});
  Schema::table('payments',function(Blueprint $t){$t->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();});
  Schema::create('court_reviews',function(Blueprint $t){$t->id();$t->foreignId('order_id')->constrained()->restrictOnDelete();$t->foreignId('user_id')->constrained()->restrictOnDelete();$t->foreignId('court_id')->constrained()->restrictOnDelete();$t->unsignedTinyInteger('rating');$t->string('comment',1000)->nullable();$t->timestamps();$t->unique(['order_id','court_id']);});
 }
 public function down(): void {Schema::dropIfExists('court_reviews');Schema::table('payments',fn(Blueprint $t)=>$t->dropConstrainedForeignId('verified_by'));Schema::table('orders',fn(Blueprint $t)=>$t->dropColumn('payment_preference'));}
};
