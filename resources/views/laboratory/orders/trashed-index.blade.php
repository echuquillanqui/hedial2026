@extends('layouts.app')
@section('content')
<div class="container-fluid generated-orders-index">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <span class="overline">LABORATORIO FISSAL</span>
            <h2 class="mb-1">Papelera de órdenes</h2>
            <p class="text-muted mb-0">Las órdenes aquí conservan sus resultados. Puedes restaurarlas cuando las necesites.</p>
        </div>
        <a href="{{ route('laboratory.orders.generated-index') }}" class="btn btn-outline-success rounded-pill px-4">Órdenes generadas</a>
    </div>

    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

    <form method="GET" class="card filter-card mb-4">
        <div class="card-body row g-3 align-items-end">
            <div class="col-xl-4 col-md-6"><label for="trash-search" class="form-label filter-label">Paciente, DNI o historia clínica</label><input id="trash-search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Buscar paciente..."></div>
            <div class="col-xl-2 col-md-3"><label for="trash-from" class="form-label filter-label">En papelera desde</label><input id="trash-from" type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
            <div class="col-xl-2 col-md-3"><label for="trash-to" class="form-label filter-label">Hasta</label><input id="trash-to" type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
            <div class="col-xl-2 col-md-4"><label for="trash-period" class="form-label filter-label">Periodo</label><select id="trash-period" name="period" class="form-select"><option value="">Todos</option><option value="M" @selected(request('period') === 'M')>Mensual</option><option value="B" @selected(request('period') === 'B')>Bimensual</option><option value="T" @selected(request('period') === 'T')>Trimestral</option><option value="S" @selected(request('period') === 'S')>Semestral</option></select></div>
            <div class="col-xl-2 col-md-4 d-flex gap-2"><button class="btn btn-success flex-grow-1"><i class="bi bi-search me-1"></i>Filtrar</button><a href="{{ route('laboratory.orders.trash-index') }}" class="btn btn-outline-secondary" title="Limpiar filtros"><i class="bi bi-x-lg"></i></a></div>
        </div>
    </form>

    <div class="card table-card"><div class="table-responsive"><table class="table align-middle mb-0">
        <thead><tr><th>Paciente</th><th>Fecha de toma</th><th>Periodo</th><th>Generado por</th><th>Resultados conservados</th><th>En papelera desde</th><th class="text-end">Acciones</th></tr></thead>
        <tbody>
        @forelse($orders as $order)
            <tr>
                <td><div class="patient-name">{{ $order->patient_name }}</div><small>DNI {{ $order->patient?->dni ?: '—' }} · H.C. {{ $order->patient?->medical_history_number ?: '—' }}</small></td>
                <td>{{ $order->sampled_at?->format('d/m/Y') ?: '—' }}</td>
                <td>{{ ['M'=>'Mensual','B'=>'Bimensual','T'=>'Trimestral','S'=>'Semestral'][$order->period] ?? $order->period }}</td>
                <td>{{ $order->generator?->name ?? 'No registrado' }}</td>
                <td>{{ $order->items_count }} examen(es)</td>
                <td class="text-nowrap">{{ $order->deleted_at?->format('d/m/Y H:i') }}</td>
                <td class="text-end"><form method="POST" action="{{ route('laboratory.orders.restore', $order->id) }}" class="d-inline" onsubmit="return confirm('¿Restaurar esta orden? Volverá a aparecer en los reportes.')">@csrf<button class="btn btn-sm btn-outline-success"><i class="bi bi-arrow-counterclockwise me-1"></i>Restaurar</button></form></td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-muted py-5">No hay órdenes en la papelera con esos filtros.</td></tr>
        @endforelse
        </tbody>
    </table></div></div>
    <div class="mt-3">{{ $orders->links() }}</div>
</div>
<style>.generated-orders-index .overline{font-size:11px;letter-spacing:2px;color:#087f5b;font-weight:800}.generated-orders-index h2{font-weight:800;color:#163d35}.generated-orders-index .filter-card,.generated-orders-index .table-card{border:0;border-radius:16px;box-shadow:0 8px 28px #183f3512}.generated-orders-index .filter-label{color:#52736c;font-size:10px;font-weight:800;letter-spacing:.06em;margin-bottom:4px;text-transform:uppercase}.generated-orders-index .table thead th{background:#f1f7f5;color:#52736c;font-size:11px;text-transform:uppercase;padding:14px;border:0}.generated-orders-index .table td{padding:15px 12px;border-color:#edf2f0}.generated-orders-index .patient-name{font-weight:750;color:#183f37}.generated-orders-index .table small{color:#82958f}</style>
@endsection
