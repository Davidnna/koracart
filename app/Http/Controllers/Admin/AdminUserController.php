<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\Request;

class AdminUserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::with('roles')->latest();
        if ($request->filled('role')) $query->whereHas('roles', fn ($q) => $q->where('slug', $request->string('role')));
        $users = $query->paginate(25)->withQueryString();
        return view('admin.users.index', compact('users'));
    }

    public function toggle(User $user, AuditService $audit)
    {
        abort_if($user->id === auth()->id(), 422, 'You cannot suspend your own administrator account.');
        abort_if($user->hasRole('admin'), 403, 'Administrator accounts cannot be suspended from this screen.');
        $user->update(['is_active' => !$user->is_active]);
        $audit->record('user.account_status_changed', $user, ['is_active' => $user->is_active]);
        return back()->with('success', 'User account status updated.');
    }
}
