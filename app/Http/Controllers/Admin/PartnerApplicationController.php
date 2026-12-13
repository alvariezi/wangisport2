<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PartnerApplicationController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->query('status', 'pending');

        abort_unless(
            in_array($filter, ['pending', 'approved', 'rejected', 'all'], true),
            400
        );

        $base = DB::table('tenants as t')
            ->whereNull('t.deleted_at')
            ->whereNotNull('t.approval_status');

        $counts = (clone $base)
            ->selectRaw('approval_status, count(*) as total')
            ->groupBy('approval_status')
            ->pluck('total', 'approval_status');

        $applications = $base
            ->join('venues as v', 'v.id', '=', 't.venue_id')
            ->leftJoin('user_tenant_roles as r', function ($join) {
                $join->on('r.tenant_id', '=', 't.id')
                    ->where('r.role', 'owner');
            })
            ->leftJoin('users as u', 'u.id', '=', 'r.user_id')
            ->leftJoin('users as reviewer', 'reviewer.id', '=', 't.reviewed_by')
            ->when(
                $filter !== 'all',
                fn ($q) => $q->where('t.approval_status', $filter)
            )
            ->select(
                't.id',
                't.display_name',
                't.approval_status',
                't.created_at',
                't.reviewed_at',
                't.rejection_reason',
                'v.name as venue_name',
                'u.name as owner_name',
                'u.email',
                'u.phone_e164',
                'reviewer.name as reviewer_name'
            )
            ->orderByDesc('t.created_at')
            ->paginate(15)
            ->withQueryString();

        return view(
            'admin.partner-applications.index',
            compact('applications', 'counts', 'filter')
        );
    }

    public function approve(Request $request, int $tenantId)
    {
        $data = $request->validate([
            'commission_rate' => [
                'required',
                'numeric',
                'min:0',
                'max:99.9999',
                'decimal:0,4'
            ]
        ]);

        $this->review($request, $tenantId, true, $data);

        return redirect()
            ->route('admin.partner-applications.index')
            ->with(
                'status',
                'Mitra disetujui. Akun, venue, tenant dan komisi telah diaktifkan.'
            );
    }

    public function reject(Request $request, int $tenantId)
    {
        $data = $request->validate([
            'rejection_reason' => [
                'required',
                'string',
                'max:500'
            ]
        ]);

        $this->review($request, $tenantId, false, $data);

        return redirect()
            ->route('admin.partner-applications.index')
            ->with(
                'status',
                'Pengajuan ditolak. Akun tetap tidak aktif.'
            );
    }

    private function review(
        Request $request,
        int $tenantId,
        bool $approve,
        array $data
    ): void {
        DB::transaction(function () use (
            $request,
            $tenantId,
            $approve,
            $data
        ) {
            $tenant = DB::table('tenants')
                ->where('id', $tenantId)
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->first();

            abort_unless($tenant, 404);

            if ($tenant->approval_status !== 'pending') {
                throw ValidationException::withMessages([
                    'application' => 'Pengajuan sudah diproses.'
                ]);
            }

            $venue = DB::table('venues')
                ->where('id', $tenant->venue_id)
                ->lockForUpdate()
                ->first();

            $owners = DB::table('user_tenant_roles')
                ->where('tenant_id', $tenantId)
                ->where('role', 'owner')
                ->lockForUpdate()
                ->pluck('user_id');

            if ($owners->count() !== 1 || !$venue) {
                throw ValidationException::withMessages([
                    'application' => 'Relasi pemilik atau venue tidak valid.'
                ]);
            }

            $owner = DB::table('users')
                ->where('id', $owners->first())
                ->where('role', 'tenant')
                ->lockForUpdate()
                ->first();

            if (
                !$owner ||
                DB::table('user_tenant_roles')
                    ->where('user_id', $owner->id)
                    ->count() !== 1 ||
                DB::table('tenants')
                    ->where('venue_id', $venue->id)
                    ->whereNull('deleted_at')
                    ->count() !== 1
            ) {
                throw ValidationException::withMessages([
                    'application' => 'Relasi mitra telah berubah. Periksa secara manual sebelum memproses.'
                ]);
            }

            $now = now();

            // Update status tenant
            DB::table('tenants')
                ->where('id', $tenantId)
                ->update([
                    'status' => $approve ? 'active' : 'inactive',
                    'approval_status' => $approve ? 'approved' : 'rejected',
                    'reviewed_by' => $request->user()->id,
                    'reviewed_at' => $now,
                    'rejection_reason' => $approve
                        ? null
                        : $data['rejection_reason'],
                    'updated_at' => $now,
                ]);

            // Update status venue
            DB::table('venues')
                ->where('id', $venue->id)
                ->update([
                    'status' => $approve ? 'active' : 'inactive',
                    'updated_at' => $now,
                ]);

            // Aktivasi akun dan verifikasi administratif
            DB::table('users')
                ->where('id', $owner->id)
                ->update([
                    'status' => $approve ? 'active' : 'inactive',
                    'email_verified_at' => $approve
                        ? $now
                        : $owner->email_verified_at,
                    'updated_at' => $now,
                ]);

            // Membuat skema komisi ketika disetujui
            if ($approve) {
                DB::table('commission_schemes')
                    ->where('tenant_id', $tenantId)
                    ->whereNull('valid_to')
                    ->update([
                        'valid_to' => $now,
                        'updated_at' => $now,
                    ]);

                DB::table('commission_schemes')
                    ->insert([
                        'tenant_id' => $tenantId,
                        'commission_rate' => $data['commission_rate'],
                        'valid_from' => $now,
                        'valid_to' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
            }
        }, 3);
    }
}
