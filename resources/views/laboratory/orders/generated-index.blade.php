@extends('layouts.app')
@section('content')
<div class="container-fluid generated-orders-index">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <span class="overline">LABORATORIO FISSAL</span>
            <h2 class="mb-1">Órdenes generadas</h2>
            <p class="text-muted mb-0">Historial de órdenes y usuario que las generó.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('laboratory.results.index') }}" class="btn btn-outline-success rounded-pill px-4">Reporte Lab</a>
            @can('laboratory.orders.create')
                <a href="{{ route('laboratory.orders.create') }}" class="btn btn-success rounded-pill px-4"><i class="bi bi-plus-lg me-1"></i>Nueva orden</a>
            @endcan
        </div>
    </div>

    <form method="GET" class="card filter-card mb-4">
        <div class="card-body row g-3 align-items-end">
            <div class="col-xl-4 col-md-6">
                <label for="generated-search" class="form-label filter-label">Paciente, DNI o historia clínica</label>
                <input id="generated-search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Buscar paciente...">
            </div>
            <div class="col-xl-2 col-md-3">
                <label for="generated-from" class="form-label filter-label">Fecha de toma desde</label>
                <input id="generated-from" type="date" name="from" value="{{ request('from') }}" class="form-control">
            </div>
            <div class="col-xl-2 col-md-3">
                <label for="generated-to" class="form-label filter-label">Fecha de toma hasta</label>
                <input id="generated-to" type="date" name="to" value="{{ request('to') }}" class="form-control">
            </div>
            <div class="col-xl-2 col-md-4">
                <label for="generated-period" class="form-label filter-label">Periodo de laboratorio</label>
                <select id="generated-period" name="period" class="form-select">
                    <option value="">Todos</option>
                    <option value="M" @selected(request('period') === 'M')>Mensual</option>
                    <option value="B" @selected(request('period') === 'B')>Bimensual</option>
                    <option value="T" @selected(request('period') === 'T')>Trimestral</option>
                    <option value="S" @selected(request('period') === 'S')>Semestral</option>
                </select>
            </div>
            <div class="col-xl-2 col-md-4 d-flex gap-2">
                <button class="btn btn-success flex-grow-1"><i class="bi bi-search me-1"></i>Filtrar</button>
                <a href="{{ route('laboratory.orders.generated-index') }}" class="btn btn-outline-secondary" aria-label="Limpiar filtros" title="Limpiar filtros"><i class="bi bi-x-lg"></i></a>
            </div>
        </div>
    </form>

    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="card table-card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Paciente</th><th>Fecha de generación</th><th>Fecha de toma</th><th>Periodo</th><th>Generado por</th><th>Avance</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
                <tbody>
                @forelse($orders as $order)
                    <tr>
                        <td><div class="patient-name">{{ $order->patient_name }}</div><small>DNI {{ $order->patient?->dni ?: '—' }} · H.C. {{ $order->patient?->medical_history_number ?: '—' }}</small></td>
                        <td class="text-nowrap">{{ $order->created_at?->format('d/m/Y H:i') ?: '—' }}</td>
                        <td>{{ $order->sampled_at?->format('d/m/Y') ?: '—' }}</td>
                        <td><span class="period">{{ ['M'=>'Mensual','B'=>'Bimensual','T'=>'Trimestral','S'=>'Semestral'][$order->period] ?? $order->period }}</span></td>
                        <td>{{ $order->generator?->name ?? 'No registrado' }}</td>
                        <td><strong>{{ $order->completed_items_count }}/{{ $order->items_count }}</strong></td>
                        <td><span class="status {{ $order->status }}">{{ $order->status === 'completed' ? 'Completado' : 'Pendiente' }}</span></td>
                        <td class="text-end"><a href="{{ route('laboratory.results.show', $order) }}" class="btn btn-sm btn-outline-success" title="Ver resultados"><i class="bi bi-eye"></i></a></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-5">No hay órdenes generadas con esos filtros.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $orders->links() }}</div>
</div>
<style>
.generated-orders-index .overline{font-size:11px;letter-spacing:2px;color:#087f5b;font-weight:800}.generated-orders-index h2{font-weight:800;color:#163d35}.generated-orders-index .filter-card,.generated-orders-index .table-card{border:0;border-radius:16px;box-shadow:0 8px 28px #183f3512}.generated-orders-index .filter-label{color:#52736c;font-size:10px;font-weight:800;letter-spacing:.06em;margin-bottom:4px;text-transform:uppercase}.generated-orders-index .table thead th{background:#f1f7f5;color:#52736c;font-size:11px;text-transform:uppercase;padding:14px;border:0}.generated-orders-index .table td{padding:15px 12px;border-color:#edf2f0}.generated-orders-index .patient-name{font-weight:750;color:#183f37}.generated-orders-index .table small{color:#82958f}.generated-orders-index .period{font-weight:700;color:#087f5b}.generated-orders-index .status{padding:5px 9px;border-radius:20px;font-size:11px;font-weight:700}.generated-orders-index .status.completed{background:#dff5e9;color:#18794e}.generated-orders-index .status.pending{background:#fff0d4;color:#9a6400}
</style>
@endsection
