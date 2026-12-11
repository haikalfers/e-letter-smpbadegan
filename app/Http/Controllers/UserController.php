<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\UserDataRequest;
use App\Models\User;
use App\Services\Audit;
use App\Services\AccountPassword;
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
        abort_unless(in_array($role, ['siswa', 'guru', 'admin'], true), 404);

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
        if ($request->validated('role') === 'admin' && ! $request->boolean('confirm_admin')) {
            return view('users.confirm-admin', ['data' => $request->safe()->only(['name','username','email','role'])]);
        }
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
        $password = $user->exists ? null : AccountPassword::generate();
        DB::transaction(function () use ($data, $user, $password) {
            $user->fill(Arr::only($data, ['name', 'username', 'email', 'role']));
            if ($password) {
                $user->password = $password;
            }
            $user->save();
            if ($user->role === Role::Admin) {
                Audit::record('user.admin_created', $user);
                return;
            }
            $profile = $user->role === Role::Siswa ? $user->studentProfile() : $user->teacherProfile();
            $profile->updateOrCreate([], Arr::only($data, array_keys(config('profiles.'.$user->role->value))));
            Audit::record($password ? 'user.created' : 'user.updated', $user);
        });

        return redirect()->route('users.index')->with('status', $password ? 'Kata sandi awal: '.$password : 'Profil tersimpan.');
    }

    public function reset(User $user)
    {
        $this->manageable($user);
        $password = AccountPassword::reset($user);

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

    public function restore(int $id)
    {
        DB::transaction(function () use ($id) {
            $user = User::onlyTrashed()->lockForUpdate()->findOrFail($id);
            $this->manageable($user);
            $user->restore();
            Audit::record('user.restored', $user);
        });
        return redirect()->route('users.index')->with('status', 'Akun berhasil dipulihkan.');
    }

    public function destroy(User $user)
    {
        $this->manageable($user);
        DB::transaction(function () use ($user) {
            Audit::record('user.deleted', $user);
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->update(['remember_token'=>Str::random(60)]);
            $user->delete();
        });

        return redirect()->route('users.index')->with('status', 'Akun dihapus.');
    }
}
