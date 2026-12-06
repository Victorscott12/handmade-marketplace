<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateUserStatusRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('q', ''));
        $role = (string) $request->input('role', '');
        $status = (string) $request->input('status', '');

        $users = User::query()
            ->with('shop')
            ->withCount(['orders', 'reviews'])
            ->when($search !== '', fn ($query) => $query->where(fn ($sub) => $sub
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->when(
                in_array($role, [User::ROLE_BUYER, User::ROLE_SELLER, User::ROLE_ADMIN], true),
                fn ($query) => $query->where('role', $role)
            )
            ->when(
                in_array($status, [User::STATUS_ACTIVE, User::STATUS_BLOCKED], true),
                fn ($query) => $query->where('status', $status)
            )
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', compact('users', 'search', 'role', 'status'));
    }

    public function show(User $user): View
    {
        $user->load([
            'shop',
            'orders' => fn ($q) => $q->with('shop')->latest()->take(10),
            'reviews' => fn ($q) => $q->with('product')->latest()->take(10),
        ])->loadCount(['orders', 'reviews']);

        return view('admin.users.show', compact('user'));
    }

    public function update(UpdateUserStatusRequest $request, User $user): RedirectResponse
    {
        $newStatus = $request->validated('status');

        if ($user->id === $request->user()->id && $newStatus === User::STATUS_BLOCKED) {
            return back()->with('error', 'You cannot lock your own administrator account.');
        }

        $user->forceFill(['status' => $newStatus])->save();

        $message = $newStatus === User::STATUS_BLOCKED
            ? "Account {$user->name} ({$user->email}) has been locked."
            : "Account {$user->name} ({$user->email}) has been unlocked.";

        return back()->with('success', $message);
    }
}
