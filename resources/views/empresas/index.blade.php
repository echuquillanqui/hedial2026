@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="mb-4">
        <h2 class="fw-bold mb-1">Empresas</h2>
        <p class="text-muted mb-0">Cada empresa administra sus propias sedes y usuarios.</p>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">Registrar empresa</div>
        <div class="card-body">
            <form action="{{ route('empresas.store') }}" method="POST" class="row g-3 align-items-end">
                @csrf
                <div class="col-md-5">
                    <label class="form-label">Nombre</label>
                    <input name="name" class="form-control" maxlength="255" required value="{{ old('name') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Código (opcional)</label>
                    <input name="code" class="form-control" maxlength="30" value="{{ old('code') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Estado</label>
                    <select name="is_active" class="form-select" required><option value="1">Activa</option><option value="0">Inactiva</option></select>
                </div>
                <div class="col-md-2"><button class="btn btn-primary w-100">Registrar</button></div>
            </form>
        </div>
    </div>

    <div class="row g-3">
        @forelse($empresas as $empresa)
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <form action="{{ route('empresas.update', $empresa) }}" method="POST" class="row g-3 align-items-end">
                            @csrf @method('PUT')
                            <div class="col-md-5"><label class="form-label">Empresa</label><input name="name" class="form-control" value="{{ $empresa->name }}" required></div>
                            <div class="col-md-3"><label class="form-label">Código</label><input name="code" class="form-control" value="{{ $empresa->code }}" maxlength="30"></div>
                            <div class="col-md-2"><label class="form-label">Sedes</label><div class="form-control bg-light">{{ $empresa->sedes_count }}</div></div>
                            <div class="col-md-1"><label class="form-label">Estado</label><select name="is_active" class="form-select"><option value="1" @selected($empresa->is_active)>Sí</option><option value="0" @selected(!$empresa->is_active)>No</option></select></div>
                            <div class="col-md-1"><button class="btn btn-outline-primary w-100">Guardar</button></div>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12"><div class="card border-0 shadow-sm p-4 text-center text-muted">No hay empresas registradas.</div></div>
        @endforelse
    </div>
</div>
@endsection
