<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AppSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(AppSettings $settings): View
    {
        $pendingUsers = User::query()
            ->where('is_admin', false)
            ->where('is_approved', false)
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('admin.settings', [
            'registrationEnabled' => $settings->registrationEnabled(),
            'pendingUsers' => $pendingUsers,
        ]);
    }

    public function update(Request $request, AppSettings $settings): RedirectResponse
    {
        $validated = $request->validate([
            'registration_enabled' => ['required', 'boolean'],
        ]);

        $settings->setRegistrationEnabled((bool) $validated['registration_enabled']);

        return redirect()
            ->route('admin.settings.edit')
            ->with('status', 'Registration settings were saved.');
    }

    public function approveUser(User $user): RedirectResponse
    {
        if (! $user->is_admin && ! $user->is_approved) {
            $user->forceFill([
                'is_approved' => true,
            ])->save();
        }

        return redirect()
            ->route('admin.settings.edit')
            ->with('status', "User {$user->email} has been approved.");
    }
}
