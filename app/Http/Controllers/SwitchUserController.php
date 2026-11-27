<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Throwable;

class SwitchUserController extends Controller
{
    /**
     * Change the account the current browser session acts as.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('status', 'Active')],
        ], [
            'user_id.exists' => 'The selected account is not active.',
        ]);

        $user = User::query()->findOrFail($data['user_id']);

        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $user->forceFill(['last_login' => now()])->save();

        $destination = $this->canOpenPreviousPage($user)
            ? redirect()->back(fallback: route('dashboard'))
            : redirect()->route('dashboard');

        return $destination->with('success', "Now using SES as {$user->name} ({$user->role}).");
    }

    private function canOpenPreviousPage(User $user): bool
    {
        try {
            $previousRoute = app('router')->getRoutes()->match(Request::create(url()->previous()));
        } catch (Throwable) {
            return true;
        }

        $middleware = $previousRoute->gatherMiddleware();

        return ! (in_array('admin', $middleware, true) && ! $user->isAdmin())
            && ! (in_array('staff', $middleware, true) && ! $user->canManageRecords());
    }
}
