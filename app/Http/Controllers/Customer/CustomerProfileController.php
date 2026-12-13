<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CustomerProfileController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();
        abort_unless($user->hasRole('customer'), 403);
        $orders = DB::table('orders')->where('user_id', $user->id);
        $totalOrders = (clone $orders)->count();
        $completedOrders = (clone $orders)->where('status', 'completed')->count();
        return view('customer.account.profile', compact('user', 'totalOrders', 'completedOrders'));
    }

    public function update(Request $request)
    {
        $user = $request->user();
        abort_unless($user->hasRole('customer'), 403);
        $data = $request->validate(['name' => ['required', 'string', 'max:255']]);
        $user->name = $data['name'];
        $user->save();
        return redirect()->route('customer.account.show')->with('profile_status', 'Profil berhasil diperbarui.');
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
