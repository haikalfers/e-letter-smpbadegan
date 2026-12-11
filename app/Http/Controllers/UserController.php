<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\UserDataRequest;
use App\Models\User;
use App\Services\Audit;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UserController extends Controller
{
    public function index()
    {
        return view('users.index');
    }

    public function create()
    {
        $role = request('role', 'siswa');
        abort_unless(in_array($role, ['siswa', 'guru'], true), 404);

        return view('users.form', ['user' => new User, 'profile' => null, 'role' => $role]);
    }

    private function manageable(User $user): void
    {
        abort_if($user->role === Role::Admin, 403);
    }

    public function edit(User $user)
    {
        $this->manageable($user);

        return view('users.form', ['user' => $user, 'role' => $user->role->value, 'profile' => $user->studentProfile ?? $user->teacherProfile]);
    }

    public function store(UserDataRequest $request)
    {
        return $this->save($request, new User);
    }

    public function update(UserDataRequest $request, User $user)
    {
        $this->manageable($user);

        return $this->save($request, $user);
    }

    private function save(UserDataRequest $request, User $user)
    {
        $data = $request->validated();
        $password = $user->exists ? null : Str::password(14);
        DB::transaction(function () use ($data, $user, $password) {
            $user->fill(Arr::only($data, ['name', 'username', 'email', 'role']));
            if ($password) {
                $user->password = $password;
            }
            $user->save();
            $profile = $user->role === Role::Siswa ? $user->studentProfile() : $user->teacherProfile();
            $profile->updateOrCreate([], Arr::only($data, array_keys(config('profiles.'.$user->role->value))));
            Audit::record($password ? 'user.created' : 'user.updated', $user);
        });

        return redirect()->route('users.index')->with('status', $password ? 'Kata sandi awal: '.$password : 'Profil tersimpan.');
    }

    public function reset(User $user)
    {
        $this->manageable($user);
        $password = Str::password(14);
        DB::transaction(function () use ($user, $password) {
            $user->update(['password' => $password, 'must_change_password' => true, 'remember_token' => Str::random(60)]);
            DB::table('sessions')->where('user_id', $user->id)->delete();
            Audit::record('user.password_reset', $user);
        });

        return back()->with('status', 'Kata sandi sementara: '.$password);
    }

    public function toggle(User $user)
    {
        $this->manageable($user);
        DB::transaction(function () use ($user) {
            $account = User::lockForUpdate()->findOrFail($user->id);
            $account->update(['is_active' => ! $account->is_active, 'remember_token' => Str::random(60)]);
            Audit::record('user.active_changed', $account, ['active' => $account->is_active]);
        });

        return back()->with('status', 'Status akun diperbarui.');
    }

    public function destroy(User $user)
    {
        $this->manageable($user);
        DB::transaction(function () use ($user) {
            Audit::record('user.deleted', $user);
            $user->delete();
        });

        return redirect()->route('users.index')->with('status', 'Akun dihapus.');
    }
}
