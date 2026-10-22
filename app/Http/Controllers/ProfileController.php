<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Services\User\ProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    public function update(ProfileUpdateRequest $request, ProfileService $profiles): RedirectResponse
    {
        $profiles->update(
            $request->user(),
            $request->safe()->only(['name', 'email', 'phone', 'bio']),
            $request->file('avatar'),
            $request->file('cover_photo'),
        );

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    public function removeAvatar(Request $request, ProfileService $profiles): RedirectResponse
    {
        $profiles->removeAvatar($request->user());

        return Redirect::route('profile.edit')->with('status', 'avatar-removed');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
