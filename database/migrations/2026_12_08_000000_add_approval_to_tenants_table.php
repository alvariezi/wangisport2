<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up(): void {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('approval_status', 20)->nullable()->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('rejection_reason', 500)->nullable();
        });
        // Recover pending self-registrations from the previous registration patch.
        $ids = DB::table('tenants as t')->join('venues as v','v.id','=','t.venue_id')
            ->join('user_tenant_roles as r','r.tenant_id','=','t.id')->join('users as u','u.id','=','r.user_id')
            ->where('t.status','pending')->where('v.status','inactive')->where('u.status','inactive')
            ->where('u.role','tenant')->where('r.role','owner')->whereNull('t.deleted_at')
            ->whereRaw("t.code = CONCAT('TNT-', v.id)")->whereRaw("t.slug = CONCAT('tenant-', v.id)")
            ->where('v.code','like','V-%')->pluck('t.id');
        DB::table('tenants')->whereIn('id',$ids)->update(['approval_status'=>'pending']);
    }
    public function down(): void {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropIndex(['approval_status']);
            $table->dropColumn(['approval_status','reviewed_at','rejection_reason']);
        });
    }
};
