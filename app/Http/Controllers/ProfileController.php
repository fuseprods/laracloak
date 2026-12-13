<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAccountRequest;
use Illuminate\Support\Facades\Auth;

class ProfileController extends Controller
{
    /**
     * Show the user's profile/preferences page.
     */
    public function show()
    {
        return view('panel.profile', [
            'user' => Auth::user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(UpdateAccountRequest $request)
    {
        $user = $request->user();
        $validated = $request->validated();

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->locale = $validated['locale'];

        if ($request->filled('password')) {
            $user->replacePassword($validated['password']);
        }

        $user->save();
        if ($request->filled('password')) {
            $request->session()->regenerate(true);
        }

        return redirect()->route('profile.show')->with('success', __('Profile updated successfully.'));
    }
}
