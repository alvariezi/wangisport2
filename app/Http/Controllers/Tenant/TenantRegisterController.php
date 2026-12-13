<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Venue;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class TenantRegisterController extends Controller
{
    public function create()
    {
        return view('pages.auth.register-tenant');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'regex:/^\+62[0-9]{8,13}$/', 'unique:users,phone_e164'],
            'venue_name' => ['required', 'string', 'max:120'],
            'tenant_name' => ['required', 'string', 'max:120'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'acknowledge' => ['accepted'],
        ]);

        DB::transaction(function () use ($data) {
            $code = 'V-' . Str::lower((string) Str::ulid());
            $venue = Venue::create([
                'name' => $data['venue_name'], 'code' => $code,
                'slug' => Str::limit(Str::slug($data['venue_name']), 60, '') . '-' . $code,
                'status' => 'inactive',
            ]);
            $tenant = Tenant::create([
                'venue_id' => $venue->id, 'code' => 'TNT-' . $venue->id,
                'slug' => 'tenant-' . $venue->id,
                'display_name' => $data['tenant_name'], 'status' => 'pending',
            ]);
            $tenant->forceFill(['approval_status' => 'pending'])->save();
            $user = User::create([
                'name' => $data['name'], 'email' => $data['email'],
                'password' => $data['password'], 'role' => 'tenant', 'status' => 'inactive',
            ]);
            $user->forceFill(['phone_e164' => $data['phone']])->save();
            DB::table('user_tenant_roles')->insert([
                'user_id' => $user->id, 'tenant_id' => $tenant->id,
                'role' => 'owner', 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('tenant_balances')->insert([
                'tenant_id' => $tenant->id, 'available_amount' => 0, 'held_amount' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        });

        return redirect()->route('login')->with('status', 'Pendaftaran mitra berhasil. Tunggu persetujuan admin sebelum mengakses dashboard tenant.');
    }
}
