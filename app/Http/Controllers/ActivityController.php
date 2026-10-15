<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\LoginActivity;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->hasRole('super_admin'), 403);
        $logins = LoginActivity::with('user')->when($request->filled('q'), fn ($query) => $query->where('email', 'like', '%'.$request->string('q')->trim().'%'))
            ->latest('created_at')->paginate(20, ['*'], 'login_page')->withQueryString();
        $audit = AuditLog::with('user')->when($request->filled('q'), function ($query) use ($request): void {
            $term = $request->string('q')->trim();
            $userIds = User::query()->where('email', 'like', '%'.$term.'%')->pluck('id');
            $query->where(fn ($filter) => $filter->where('action', 'like', '%'.$term.'%')->orWhereHas('user', fn ($user) => $user->where('email', 'like', '%'.$term.'%')));
            if ($userIds->isNotEmpty()) {
                $query->orWhere(fn ($target) => $target->where('auditable_type', (new User())->getMorphClass())->whereIn('auditable_id', $userIds));
            }
        })
            ->latest()->paginate(20, ['*'], 'audit_page')->withQueryString();
        return view('activity.index', compact('logins', 'audit'));
    }
}
