<?php

namespace App\Http\Controllers;

use App\Models\Empresa;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EmpresaController extends Controller
{
    public function __construct()
    {
        $this->middleware('role:superadmin');
    }

    public function index()
    {
        $empresas = Empresa::query()->withCount('sedes')->orderBy('name')->get();

        return view('empresas.index', compact('empresas'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:empresas,name'],
            'code' => ['nullable', 'string', 'max:30', 'unique:empresas,code'],
            'is_active' => ['required', 'boolean'],
        ]);

        Empresa::query()->create($data);

        return redirect()->route('empresas.index')->with('success', 'Empresa registrada. Ahora puede crear sus sedes.');
    }

    public function update(Request $request, Empresa $empresa)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('empresas', 'name')->ignore($empresa->id)],
            'code' => ['nullable', 'string', 'max:30', Rule::unique('empresas', 'code')->ignore($empresa->id)],
            'is_active' => ['required', 'boolean'],
        ]);

        $empresa->update($data);

        return redirect()->route('empresas.index')->with('success', 'Empresa actualizada.');
    }
}
