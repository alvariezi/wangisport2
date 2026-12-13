<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();
        if ($user === null || ! $user->hasRole($role)) {
            abort(403);
        }

        if ($role === 'tenant') {
            $tenantId = \Illuminate\Support\Facades\DB::table('user_tenant_roles')->where('user_id', $user->id)->value('tenant_id');
            $allowed = \Illuminate\Support\Facades\DB::table('tenants as t')->join('venues as v','v.id','=','t.venue_id')
                ->where('t.id',$tenantId)->whereNull('t.deleted_at')->where('t.status','active')->where('v.status','active')
                ->where(fn($q)=>$q->whereNull('t.approval_status')->orWhere('t.approval_status','approved'))->exists();
            abort_unless($allowed,403,'Mitra belum disetujui atau tidak aktif.');
        }
        return $next($request);
    }
}
