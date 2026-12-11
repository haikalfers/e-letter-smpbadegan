<?php

namespace App\Http\Controllers;

use App\Http\Requests\AccountRequest;
use Illuminate\Support\Str;

class AccountController extends Controller
{
    public function password()
    {
        return view('account.password');
    }

    public function profile()
    {
        return view('account.profile');
    }

    public function updatePassword(AccountRequest $request)
    {
        $request->user()->update(['password' => $request->validated('password'), 'must_change_password' => false, 'remember_token' => Str::random(60)]);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('status', 'Kata sandi berhasil diubah.');
    }

    public function updateProfile(AccountRequest $request)
    {
        $request->user()->update($request->validated());

        return back()->with('status', 'Profil berhasil disimpan.');
    }
}
