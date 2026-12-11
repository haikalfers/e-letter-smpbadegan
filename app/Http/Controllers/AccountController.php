<?php

namespace App\Http\Controllers;

use App\Http\Requests\AccountRequest;
use App\Models\User;
use App\Services\AccountPassword;
use App\Services\Audit;
use Illuminate\Support\Facades\DB;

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
        $version = DB::transaction(function () use ($request): int {
            $user = User::lockForUpdate()->findOrFail($request->user()->id);
            abort_unless($user->is_active && $user->auth_version === $request->session()->get('auth_version'), 403);
            $user->fill(['password' => $request->validated('password'), 'must_change_password' => false]);
            AccountPassword::revoke($user);
            Audit::record('user.password_changed', $user);

            return $user->auth_version;
        });
        $request->user()->refresh();
        $request->session()->regenerate(true);
        $request->session()->put('auth_version', $version);

        return redirect()->route('dashboard')->with('status', 'Kata sandi berhasil diubah.');
    }

    public function updateProfile(AccountRequest $request)
    {
        $request->user()->update($request->validated());

        return back()->with('status', 'Profil berhasil disimpan.');
    }
}
