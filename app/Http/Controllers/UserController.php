<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\OperationalArea;
use App\Models\Empresa;
use App\Support\CurrentSede;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Models\Sede;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    private const PROFESSIONS = [
        'MEDICO', 'ENFERMERA', 'NUTRICIONISTA', 'PSICOLOGO', 'TRABAJADOR SOCIAL',
        'ADMINISTRATIVO', 'LABORATORIO', 'SUPERADMIN',
    ];

    public function __construct()
    {
        $this->middleware('permission:users.view')->only(['index']);
        $this->middleware('permission:users.create')->only(['store']);
        $this->middleware('permission:users.edit')->only(['update']);
        $this->middleware('permission:users.delete')->only(['destroy']);
        $this->middleware('permission:roles.create')->only(['storeRole']);
        $this->middleware('permission:permissions.create')->only(['storePermission']);
        $this->middleware('permission:users.assign.massive')->only(['bulkAssignPermissions', 'bulkUpdatePermissions']);
        $this->middleware('permission:users.assign.individual')->only(['store', 'update', 'permissionsManager', 'updateUserPermissions']);
    }

    public function index()
    {
        $manageableEmpresaIds = $this->manageableEmpresaIds();
        $manageableSedeIds = $this->manageableSedeIds();

        $users = User::with(['roles', 'permissions', 'empresa', 'sedes.empresa', 'operationalAreas.sede'])
            ->when(! auth()->user()?->hasRole('superadmin'), function ($query) use ($manageableSedeIds) {
                $query->whereIn('empresa_id', $this->manageableEmpresaIds());
            })
            ->orderBy('name', 'asc')
            ->get();
        $roles = Role::with('permissions')->orderBy('name')->get();
        $permissions = Permission::orderBy('name')->get();

        $sedes = Sede::with('empresa')->whereIn('id', $manageableSedeIds)
            ->orderBy('name')
            ->get();
        $companies = Empresa::query()->where('is_active', true)
            ->when(! auth()->user()?->hasRole('superadmin'), fn ($query) => $query->whereIn('id', $manageableEmpresaIds))
            ->orderBy('name')->get();
        $operationalAreas = OperationalArea::query()
            ->with('sede')
            ->whereIn('sede_id', $manageableSedeIds)
            ->orderBy('name')
            ->get();

        return view('users.index', compact('users', 'roles', 'permissions', 'sedes', 'companies', 'operationalAreas'));
    }

    public function permissionsManager()
    {
        $users = User::with('permissions')
            ->when(! auth()->user()?->hasRole('superadmin'), fn ($query) => $query->whereIn('empresa_id', $this->manageableEmpresaIds()))
            ->orderBy('name', 'asc')->get();
        $roles = Role::with('permissions')->orderBy('name')->get();
        $permissions = Permission::orderBy('name')->get();

        $permissionManagerUsers = $users->map(function ($user) {
            return [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'permissions' => $user->permissions->pluck('name')->values(),
            ];
        })->values();

        $permissionCatalog = $permissions->pluck('name')->values();
        $rolesCatalog = $roles->pluck('name')->values();

        return view('users.permissions-manager', compact(
            'users',
            'roles',
            'permissions',
            'permissionManagerUsers',
            'permissionCatalog',
            'rolesCatalog'
        ));
    }

    public function create()
    {
        //
    }

    public function store(Request $request)
    {
        $empresaId = $this->requestedEmpresaId($request);
        $this->ensureManagedSedes($request->input('sedes', []));

        $request->validate([
            'name'             => 'required|string|max:255',
            'username'         => 'required|string|max:255|unique:users,username',
            'email'            => 'required|string|email|max:255|unique:users,email',
            'dni'              => ['nullable', 'regex:/^[0-9]{8,9}$/', 'unique:users,dni'],
            'password'         => 'required|string|min:8',
            'profession'       => ['nullable', Rule::in(self::PROFESSIONS)],
            'license_number'   => 'nullable|string|unique:users,license_number',
            'specialty_number' => 'nullable|string|unique:users,specialty_number',
            'roles'            => 'nullable|array',
            'roles.*'          => 'exists:roles,name',
            'permissions'      => 'nullable|array',
            'permissions.*'    => 'exists:permissions,name',
            'sedes'            => 'nullable|array',
            'sedes.*'          => 'exists:sedes,id',
            'empresa_id'       => [auth()->user()?->hasRole('superadmin') ? 'nullable' : 'required', 'integer', Rule::exists('empresas', 'id')->where(fn ($query) => $query->where('is_active', true))],
            'operational_areas' => 'nullable|array',
            'operational_areas.*' => 'distinct|exists:operational_areas,id',
            'digital_seal'     => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ]);

        $this->ensureSedesBelongToEmpresa($request->input('sedes', []), $empresaId);

        $this->ensureOperationalAreasMatchSedes(
            $request->input('operational_areas', []),
            $request->input('sedes', [])
        );

        $userData = [
            'empresa_id'       => $empresaId,
            'name'             => $request->name,
            'username'         => $request->username,
            'email'            => $request->email,
            'dni'              => $request->dni,
            'password'         => Hash::make($request->password),
            'profession'       => $request->profession,
            'license_number'   => $request->license_number,
            'specialty_number' => $request->specialty_number,
        ];

        if ($request->hasFile('digital_seal')) {
            $userData['digital_seal_path'] = $request->file('digital_seal')
                ->store('users/digital-seals', 'public');
        }

        $user = User::create($userData);

        $user->syncRoles($request->input('roles', []));
        $user->syncPermissions($request->input('permissions', []));
        $user->sedes()->sync($request->input('sedes', []));
        $user->operationalAreas()->sync($request->input('operational_areas', []));

        return redirect()->route('users.index')->with('success', 'Personal registrado correctamente.');
    }

    public function show(string $id)
    {
        //
    }

    public function edit(string $id)
    {
        //
    }

    public function update(Request $request, User $user)
    {
        $this->ensureManageableUser($user);
        $empresaId = $this->requestedEmpresaId($request);
        $this->ensureManagedSedes($request->input('sedes', []));

        $request->validate([
            'name'             => 'required|string|max:255',
            'username'         => ['required', 'string', 'max:255', Rule::unique('users')->ignore($user->id)],
            'email'            => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'dni'              => ['nullable', 'regex:/^[0-9]{8,9}$/', Rule::unique('users')->ignore($user->id)],
            'password'         => 'nullable|string|min:8',
            'profession'       => ['nullable', Rule::in(self::PROFESSIONS)],
            'license_number'   => ['nullable', 'string', Rule::unique('users')->ignore($user->id)],
            'specialty_number' => ['nullable', 'string', Rule::unique('users')->ignore($user->id)],
            'roles'            => 'nullable|array',
            'roles.*'          => 'exists:roles,name',
            'permissions'      => 'nullable|array',
            'permissions.*'    => 'exists:permissions,name',
            'sedes'            => 'nullable|array',
            'sedes.*'          => 'exists:sedes,id',
            'empresa_id'       => [auth()->user()?->hasRole('superadmin') ? 'nullable' : 'required', 'integer', Rule::exists('empresas', 'id')->where(fn ($query) => $query->where('is_active', true))],
            'operational_areas' => 'nullable|array',
            'operational_areas.*' => 'distinct|exists:operational_areas,id',
            'digital_seal'     => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'remove_digital_seal' => ['nullable', 'boolean'],
        ]);

        $this->ensureSedesBelongToEmpresa($request->input('sedes', []), $empresaId);

        $this->ensureOperationalAreasMatchSedes(
            $request->input('operational_areas', []),
            $request->input('sedes', [])
        );

        $data = $request->only([
            'name',
            'username',
            'email',
            'dni',
            'profession',
            'license_number',
            'specialty_number'
        ]);
        $data['empresa_id'] = $empresaId;

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $previousSeal = $user->digital_seal_path;

        if ($request->hasFile('digital_seal')) {
            $data['digital_seal_path'] = $request->file('digital_seal')
                ->store('users/digital-seals', 'public');
        } elseif ($request->boolean('remove_digital_seal')) {
            $data['digital_seal_path'] = null;
        }

        $user->update($data);

        if ($previousSeal && ($request->hasFile('digital_seal') || $request->boolean('remove_digital_seal'))) {
            Storage::disk('public')->delete($previousSeal);
        }
        $user->syncRoles($request->input('roles', []));
        $user->syncPermissions($request->input('permissions', []));
        $user->sedes()->sync($request->input('sedes', []));
        $user->operationalAreas()->sync($request->input('operational_areas', []));

        return redirect()->route('users.index')->with('success', 'Datos del personal actualizados.');
    }

    public function updateUserPermissions(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,name',
        ]);

        $user = User::findOrFail($request->user_id);
        $this->ensureManageableUser($user);
        $user->syncPermissions($request->input('permissions', []));

        return redirect()->route('users.permissions-manager')->with('success', 'Permisos actualizados correctamente para el usuario seleccionado.');
    }

    public function bulkUpdatePermissions(Request $request)
    {
        $request->validate([
            'user_ids' => 'required|array|min:1',
            'user_ids.*' => 'exists:users,id',
            'mode' => 'required|in:add,replace,remove',
            'permissions' => 'required|array|min:1',
            'permissions.*' => 'exists:permissions,name',
        ]);

        $users = User::whereIn('id', $request->user_ids)->get();
        foreach ($users as $user) $this->ensureManageableUser($user);
        $permissions = $request->input('permissions', []);

        foreach ($users as $user) {
            if ($request->mode === 'replace') {
                $user->syncPermissions($permissions);
                continue;
            }

            if ($request->mode === 'add') {
                $user->givePermissionTo($permissions);
                continue;
            }

            $user->revokePermissionTo($permissions);
        }

        return redirect()->route('users.permissions-manager')->with('success', 'Asignación masiva de permisos completada.');
    }

    public function destroy(User $user)
    {
        $this->ensureManageableUser($user);
        if (auth()->id() === $user->id) {
            return redirect()->route('users.index')->with('error', 'No puedes eliminar tu propia cuenta.');
        }

        $user->delete();

        return redirect()->route('users.index')->with('success', 'Usuario eliminado con éxito.');
    }

    private function ensureOperationalAreasMatchSedes(array $operationalAreaIds, array $sedeIds): void
    {
        if (empty($operationalAreaIds)) {
            return;
        }

        if (empty($sedeIds)) {
            throw ValidationException::withMessages([
                'operational_areas' => 'Debe asignar al menos una sede para vincular áreas operativas.',
            ]);
        }

        $validCount = OperationalArea::query()
            ->whereIn('id', $operationalAreaIds)
            ->whereIn('sede_id', $sedeIds)
            ->count();

        if ($validCount !== count(array_unique($operationalAreaIds))) {
            throw ValidationException::withMessages([
                'operational_areas' => 'Solo puede asignar áreas operativas que pertenezcan a las sedes seleccionadas.',
            ]);
        }
    }

    private function ensureManagedSedes(array $sedeIds): void
    {
        if (auth()->user()?->hasRole('superadmin') || empty($sedeIds)) {
            return;
        }

        $manageableSedeIds = $this->manageableSedeIds();
        $selectedSedes = array_map('intval', $sedeIds);

        foreach ($selectedSedes as $sedeId) {
            if (! in_array($sedeId, $manageableSedeIds, true)) {
                throw ValidationException::withMessages([
                    'sedes' => 'Solo puede asignar usuarios a sedes de su empresa.',
                ]);
            }
        }
    }

    private function manageableSedeIds(): array
    {
        if (auth()->user()?->hasRole('superadmin')) {
            return Sede::query()->pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        $empresaId = CurrentSede::model()?->empresa_id;

        return $empresaId
            ? Sede::query()->where('empresa_id', $empresaId)->pluck('id')->map(fn ($id) => (int) $id)->all()
            : [];
    }

    private function manageableEmpresaIds(): array
    {
        if (auth()->user()?->hasRole('superadmin')) {
            return Empresa::query()->pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        $empresaId = CurrentSede::model()?->empresa_id;

        return $empresaId ? [(int) $empresaId] : [];
    }

    private function requestedEmpresaId(Request $request): ?int
    {
        if (auth()->user()?->hasRole('superadmin')) {
            return $request->filled('empresa_id') ? $request->integer('empresa_id') : null;
        }

        return CurrentSede::model()?->empresa_id;
    }

    private function ensureSedesBelongToEmpresa(array $sedeIds, ?int $empresaId): void
    {
        if (auth()->user()?->hasRole('superadmin') && $empresaId === null) return;
        if ($sedeIds === []) return;

        $count = Sede::query()->where('empresa_id', $empresaId)->whereIn('id', array_map('intval', $sedeIds))->count();
        if ($count !== count(array_unique(array_map('intval', $sedeIds)))) {
            throw ValidationException::withMessages(['sedes' => 'Las sedes asignadas deben pertenecer a la empresa seleccionada.']);
        }
    }

    private function ensureManageableUser(User $user): void
    {
        if (auth()->user()?->hasRole('superadmin')) return;
        if (! in_array((int) $user->empresa_id, $this->manageableEmpresaIds(), true)) {
            abort(403, 'No puede administrar usuarios de otra empresa.');
        }
    }

    public function storeRole(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:150|unique:roles,name',
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,name',
        ]);

        $role = Role::create(['name' => $request->name, 'guard_name' => 'web']);
        $role->syncPermissions($request->input('permissions', []));

        return redirect()->route('users.index')->with('success', 'Rol creado correctamente.');
    }

    public function storePermission(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:150|unique:permissions,name',
        ]);

        Permission::create(['name' => $request->name, 'guard_name' => 'web']);

        return redirect()->route('users.index')->with('success', 'Permiso creado correctamente.');
    }

    public function bulkAssignPermissions(Request $request)
    {
        $request->validate([
            'user_ids' => 'required|array|min:1',
            'user_ids.*' => 'exists:users,id',
            'mode' => 'required|in:replace,add',
            'roles' => 'nullable|array',
            'roles.*' => 'exists:roles,name',
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,name',
        ]);

        $users = User::whereIn('id', $request->user_ids)->get();

        foreach ($users as $user) {
            if ($request->mode === 'replace') {
                $user->syncRoles($request->input('roles', []));
                $user->syncPermissions($request->input('permissions', []));
            } else {
                if ($request->filled('roles')) {
                    $user->assignRole($request->input('roles', []));
                }
                if ($request->filled('permissions')) {
                    $user->givePermissionTo($request->input('permissions', []));
                }
            }
        }

        return redirect()->route('users.index')->with('success', 'Asignación masiva completada.');
    }
}
