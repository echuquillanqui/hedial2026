@extends('layouts.app')
@section('content')
<div class="container-fluid fissal-index">
    <div class="mb-4"><span class="overline">REVISIÓN DE DATOS</span><h2>Confirmar importación de laboratorio</h2><p class="text-muted mb-0">Fecha {{ \Carbon\Carbon::parse($date)->format('d/m/Y') }} · Periodo {{ ['M'=>'Mensual','B'=>'Bimensual','T'=>'Trimestral','S'=>'Semestral'][$period] ?? $period }}. Revisa que cada DNI y paciente coincidan antes de guardar.</p></div>
    <div class="alert alert-info">Los resultados ya registrados se conservarán. Las filas sin coincidencia única por DNI o con valores inválidos se omitirán.</div>
    <div class="small text-muted mb-3">Filas encontradas: {{ count($rows) }} · Coincidencias listas: {{ collect($rows)->filter(fn ($row) => $row['patient_id'] && $row['bad_values'] === [])->count() }} · Requieren revisión: {{ collect($rows)->filter(fn ($row) => ! $row['patient_id'] || $row['bad_values'] !== [])->count() }}</div>
    <div class="card filter-card"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
        <thead><tr><th>Hoja</th><th>DNI</th><th>Paciente en archivo</th><th>Coincidencia en sistema</th><th>Fosfatasa alcalina</th><th>Hematocrito</th><th>Hemoglobina</th><th>Urea pre</th><th>Urea post</th><th>Revisión</th></tr></thead>
        <tbody>
        @forelse($rows as $row)
            @php($valid = $row['patient_id'] && $row['bad_values'] === [])
            <tr class="{{ $valid ? '' : 'table-warning' }}">
                <td>{{ $row['sheet'] }}</td><td class="text-nowrap">{{ $row['dni'] }}</td><td>{{ $row['patient_name_file'] }}</td>
                <td>{{ $row['patient_name_system'] ?? 'NO ENCONTRADO' }}</td>
                @foreach(['Fosfatasa alcalina','Hematocrito','Hemoglobina','Urea pre diálisis','Urea post diálisis'] as $testName)
                    @php($result = collect($row['values'])->firstWhere('name', $testName))
                    <td>{{ $result['value'] ?? '—' }} @if($result && collect($row['existing'])->contains(true))<small class="text-muted">(existente)</small>@endif</td>
                @endforeach
                <td>{{ $row['bad_values'] ? 'Dato no numérico: '.implode(', ', $row['bad_values']) : $row['patient_status'] }}</td>
            </tr>
        @empty
            <tr><td colspan="10" class="text-center text-muted py-4">No se encontraron filas con DNI y resultados.</td></tr>
        @endforelse
        </tbody>
    </table></div></div>
    <div class="d-flex gap-2 mt-3">
        @if(collect($rows)->contains(fn ($row) => $row['patient_id'] && $row['bad_values'] === []))
            <form method="POST" action="{{ route('laboratory.orders.import-confirm') }}" onsubmit="return confirm('¿Guardar los resultados de las filas válidas? Los valores existentes no se reemplazarán.')">@csrf<input type="hidden" name="token" value="{{ $token }}"><button class="btn btn-success rounded-pill px-4"><i class="bi bi-check2-circle me-2"></i>Guardar resultados revisados</button></form>
        @endif
        <a href="{{ route('laboratory.results.index') }}" class="btn btn-outline-secondary rounded-pill px-4">Cancelar</a>
    </div>
</div>
@endsection
