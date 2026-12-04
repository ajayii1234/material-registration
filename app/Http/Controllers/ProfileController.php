<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Lets any signed-in account (preparer, approver 1, approver 2, IT) change
 * its own password after signing in.
 */
class ProfileController extends Controller
{
    public function edit(): View
    {
        return view('profile.password');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'current_password.current_password' => 'Your current password is not correct.',
            'password.confirmed' => 'The two new passwords do not match.',
        ]);

        $request->user()->update([
            'password' => $data['password'],
        ]);

        return redirect()
            ->route('password.change')
            ->with('status', 'Your password has been changed. Use the new password the next time you sign in.');
    }
}
