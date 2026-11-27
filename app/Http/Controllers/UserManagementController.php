<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::query();

        if ($request->filled('status') && in_array($request->query('status'), ['Active', 'Inactive'], true)) {
            $query->where('status', $request->query('status'));
        }

        return view('users.index', [
            'users' => $query->orderBy('role')->orderBy('name')->paginate(20)->withQueryString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:50'],
            'last_name' => ['required', 'string', 'max:50'],
            'username' => ['required', 'string', 'alpha_dash', 'max:50', 'unique:users,username'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(['Admin', 'Staff', 'User'])],
        ]);

        $user = User::query()->create([
            ...$data,
            'name' => trim($data['first_name'].' '.$data['last_name']),
            'username' => Str::lower($data['username']),
            'email' => Str::lower($data['email']),
            'password' => Hash::make(Str::random(64)),
            'status' => 'Active',
        ]);

        return back()->with('success', "Account {$user->username} added.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', Rule::in(['Admin', 'Staff', 'User'])],
            'status' => ['required', Rule::in(['Active', 'Inactive'])],
        ]);

        DB::transaction(function () use ($user, $data): void {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->getKey());

            if ($lockedUser->isAdmin() && ($data['role'] !== 'Admin' || $data['status'] !== 'Active')) {
                $activeAdmins = User::query()
                    ->where('role', 'Admin')
                    ->where('status', 'Active')
                    ->lockForUpdate()
                    ->count();

                if ($activeAdmins <= 1) {
                    throw ValidationException::withMessages([
                        'status' => 'The system must retain at least one active administrator.',
                    ]);
                }
            }

            $lockedUser->update($data);
        });

        return back()->with('success', 'Account access updated successfully.');
    }

    /**
     * Delete an account. Only an active administrator reaches this action and that
     * administrator cannot delete their own account, so one active administrator always remains.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user()?->is($user)) {
            throw ValidationException::withMessages([
                'user' => 'Switch to another account before deleting the account you are using.',
            ]);
        }

        $user->delete();

        return back()->with('success', "Account {$user->username} deleted.");
    }
}
