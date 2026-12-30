<?php

namespace App\Http\Controllers;

use App\Models\Sede;
use App\Models\Empresa;
use App\Models\Warehouse;
use App\Support\CurrentSede;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SedeController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:users.view')->only(['index']);
        $this->middleware('permission:users.create')->only(['store']);
        $this->middleware('permission:users.edit')->only(['update']);
    }

    public function index()
    {
        $isSuperadmin = auth()->user()?->hasRole('superadmin') ?? false;
        $empresaId = CurrentSede::model()?->empresa_id;
        $sedes = Sede::with('empresa')
            ->when(! $isSuperadmin, fn ($query) => $query->where('empresa_id', $empresaId))
            ->orderByDesc('is_principal')->orderBy('name')->get();
        $empresas = Empresa::query()->where('is_active', true)
            ->when(! $isSuperadmin, fn ($query) => $query->whereKey($empresaId))
            ->orderBy('name')->get();

        return view('sedes.index', compact('sedes', 'empresas'));
    }

    public function store(Request $request)
    {
        $isSuperadmin = auth()->user()?->hasRole('superadmin') ?? false;
        $empresaId = $isSuperadmin ? $request->integer('empresa_id') : CurrentSede::model()?->empresa_id;
        abort_unless($empresaId, 403, 'Seleccione una empresa válida para registrar la sede.');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('sedes', 'name')->where(fn ($query) => $query->where('empresa_id', $empresaId))],
            'code' => ['nullable', 'string', 'max:30', Rule::unique('sedes', 'code')->where(fn ($query) => $query->where('empresa_id', $empresaId))],
            'is_active' => ['required', 'boolean'],
            'is_principal' => ['required', 'boolean'],
            'empresa_id' => ['sometimes', Rule::exists('empresas', 'id')->where(fn ($query) => $query->where('is_active', true))],
        ]);
        $validated['empresa_id'] = $empresaId;

        if (! (bool) $validated['is_principal'] && ! Sede::query()->where('empresa_id', $empresaId)->where('is_principal', true)->exists()) {
            $validated['is_principal'] = true;
        }

        DB::transaction(function () use ($validated, $empresaId) {
            if ((bool) $validated['is_principal']) {
                Sede::query()->where('empresa_id', $empresaId)->update(['is_principal' => false]);
                Warehouse::query()->whereIn('sede_id', Sede::query()->where('empresa_id', $empresaId)->select('id'))->update(['is_principal' => false]);
            }

            $sede = Sede::create($validated);

            $warehouse = Warehouse::query()->firstOrCreate(
                ['sede_id' => $sede->id],
                ['name' => 'Almacén ' . $sede->name, 'is_principal' => false, 'is_active' => true]
            );

            if ((bool) $sede->is_principal) {
                $warehouse->update(['is_principal' => true]);
            }
        });

        return redirect()->route('sedes.index')->with('success', 'Sede creada correctamente.');
    }

    public function update(Request $request, Sede $sede)
    {
        abort_if(! auth()->user()?->hasRole('superadmin') && (int) CurrentSede::model()?->empresa_id !== (int) $sede->empresa_id, 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('sedes', 'name')->where(fn ($query) => $query->where('empresa_id', $sede->empresa_id))->ignore($sede->id)],
            'code' => ['nullable', 'string', 'max:30', Rule::unique('sedes', 'code')->where(fn ($query) => $query->where('empresa_id', $sede->empresa_id))->ignore($sede->id)],
            'is_active' => ['required', 'boolean'],
            'is_principal' => ['required', 'boolean'],
        ]);

        if (! (bool) $validated['is_principal'] && $sede->is_principal && ! Sede::query()->where('empresa_id', $sede->empresa_id)->where('id', '!=', $sede->id)->where('is_principal', true)->exists()) {
            return redirect()->route('sedes.index')->withErrors([
                'is_principal' => 'Debe existir al menos una sede principal activa.',
            ]);
        }

        DB::transaction(function () use ($validated, $sede) {
            if ((bool) $validated['is_principal']) {
                Sede::query()->where('empresa_id', $sede->empresa_id)->where('id', '!=', $sede->id)->update(['is_principal' => false]);
                Warehouse::query()->whereIn('sede_id', Sede::query()->where('empresa_id', $sede->empresa_id)->select('id'))->update(['is_principal' => false]);
            }

            $sede->update($validated);

            $warehouse = Warehouse::query()->firstOrCreate(
                ['sede_id' => $sede->id],
                ['name' => 'Almacén ' . $sede->name, 'is_principal' => false, 'is_active' => true]
            );

            $warehouse->update([
                'name' => 'Almacén ' . $sede->name,
                'is_principal' => (bool) $sede->is_principal,
            ]);
        });

        return redirect()->route('sedes.index')->with('success', 'Sede actualizada correctamente.');
    }
}
