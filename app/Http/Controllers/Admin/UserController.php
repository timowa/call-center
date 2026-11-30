<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Area, User};
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, DB};
use Illuminate\Validation\{Rule, ValidationException};
use Inertia\Inertia;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    private function roles(): array
    {
        $names = ['cov_112' => 'Оператор ЦОВ', 'edds' => 'Оператор ЕДДС', 'op_01' => 'Оператор 01', 'gas' => 'Оператор службы газа'];
        return Role::where('guard_name', 'web')->orderBy('id')->get(['name'])
            ->map(fn ($role) => ['value' => $role->name, 'label' => $role->name, 'default_name' => $names[$role->name] ?? $role->name])->all();
    }

    public function index()
    {
        return Inertia::render('Admin/Users', [
            'adminLogin' => Auth::guard('admin')->user()->login,
            'users' => User::with('roles:id,name')->orderBy('id')->get(['id', 'uid', 'name'])
                ->map(fn ($user) => ['id' => $user->id, 'uid' => $user->uid, 'name' => $user->name, 'roles' => $user->roles->pluck('name')]),
        ]);
    }

    public function create()
    {
        return Inertia::render('Admin/UserEdit', ['adminLogin' => Auth::guard('admin')->user()->login, 'managedUser' => null, 'roles' => $this->roles(), 'areas' => Area::orderBy('name')->get(['id', 'name'])]);
    }

    public function edit(int $id)
    {
        $user = User::with('roles')->findOrFail($id);
        return Inertia::render('Admin/UserEdit', [
            'adminLogin' => Auth::guard('admin')->user()->login,
            'managedUser' => ['id' => $user->id, 'uid' => $user->uid, 'name' => $user->name, 'area_id' => $user->area_id, 'role' => $user->roles->first()?->name],
            'roles' => $this->roles(),
            'areas' => Area::orderBy('name')->get(['id', 'name']),
        ]);
    }

    private function validated(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'role' => ['required', 'string', Rule::exists('roles', 'name')->where('guard_name', 'web')],
            'name' => ['required', 'string', 'max:255'],
            'area_id' => [Rule::requiredIf($request->input('role') !== 'cov_112'), 'nullable', 'integer', 'exists:areas,id'],
            'uid' => ['required', 'string', 'max:255', 'regex:/^\S+$/u', Rule::unique('users', 'uid')->ignore($user?->id)],
            'password' => [$user ? 'nullable' : 'required', 'string', 'max:255'],
        ], [
            'role.required' => 'Выберите роль.', 'role.exists' => 'Выберите существующую роль.',
            'name.required' => 'Укажите имя пользователя.', 'uid.required' => 'Укажите логин.',
            'uid.unique' => 'Этот логин уже занят.', 'uid.regex' => 'Логин не должен содержать пробелы.',
            'password.required' => 'Укажите пароль.',
            'area_id.required' => 'Выберите район.', 'area_id.exists' => 'Выберите существующий район.',
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($data) {
            $user = User::create(collect($data)->only(['name', 'uid', 'password', 'area_id'])->all());
            $user->syncRoles([$data['role']]);
        });
        return redirect()->route('admin.users.index');
    }

    public function update(Request $request, int $id)
    {
        $user = User::findOrFail($id);
        $data = $this->validated($request, $user);
        DB::transaction(function () use ($user, $data) {
            $user->fill(collect($data)->only(['name', 'uid', 'area_id'])->all());
            if (isset($data['password']) && $data['password'] !== '') {
                $user->password = $data['password'];
                $user->remember_token = null;
            }
            $user->save();
            $user->syncRoles([$data['role']]);
        });
        return redirect()->route('admin.users.index');
    }

    public function destroy(int $id)
    {
        $user = User::findOrFail($id);
        try {
            DB::transaction(function () use ($user) {
                $user->delete();
                $user->roles()->detach();
                $user->permissions()->detach();
                DB::table('sessions')->where('user_id', $user->id)->delete();
            });
        } catch (QueryException $exception) {
            if (in_array((string) $exception->getCode(), ['23000', '23503'], true)) {
                throw ValidationException::withMessages(['delete' => 'Пользователь связан с карточками или учебными данными. Удаление невозможно.']);
            }
            throw $exception;
        }
        return redirect()->route('admin.users.index');
    }
}
