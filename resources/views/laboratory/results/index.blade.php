@extends('layouts.app')
@section('content')
<div class="container-fluid fissal-index" x-data="{selected:[], selectAllFiltered:false, applyFilters() { this.$refs.filters.requestSubmit() }}">
 <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4"><div><span class="overline">GESTIÓN CLÍNICA</span><h2>Laboratorio FISSAL</h2><p class="text-muted mb-0">Resultados, seguimiento e impresión por paciente.</p></div><div class="d-flex gap-2 flex-wrap align-items-center"><form method="GET" action="{{ route('laboratory.results.export') }}" class="d-flex gap-2 flex-wrap align-items-center" x-data="{range:false}" @submit="if(range){$refs.month.disabled=true}else{$refs.from.disabled=true;$refs.to.disabled=true}"><label class="small mb-0"><input type="checkbox" x-model="range"> Rango de fechas</label><label for="export-month" class="visually-hidden">Mes a exportar</label><input id="export-month" x-ref="month" type="month" name="month" value="{{ request('date') ? substr(request('date'), 0, 7) : now()->format('Y-m') }}" class="form-control" x-show="!range" required><label for="export-from" class="visually-hidden">Desde</label><input id="export-from" x-ref="from" type="date" name="from" class="form-control" x-show="range" :required="range"><label for="export-to" class="visually-hidden">Hasta</label><input id="export-to" x-ref="to" type="date" name="to" class="form-control" x-show="range" :required="range"><button class="btn btn-outline-success rounded-pill px-4 text-nowrap"><i class="bi bi-file-earmark-excel me-2"></i>Exportar Excel</button></form>@can('laboratory.results.update')<button type="button" class="btn btn-outline-success rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#digitalSealModal"><i class="bi bi-patch-check me-2"></i>Mi sello digital</button>@endcan @can('laboratory.orders.create')<a href="{{ route('laboratory.orders.create') }}" class="btn btn-success rounded-pill px-4"><i class="bi bi-plus-lg me-2"></i>Nueva orden</a>@endcan</div></div>
 @if(session('success'))<div class="alert alert-success border-0">{{ session('success') }}</div>@endif
 @if($errors->any())<div class="alert alert-danger border-0"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
 @can('laboratory.orders.create')
 <div class="card filter-card mb-4"><div class="card-body"><div class="row g-3 align-items-end">
  <div class="col-12"><strong class="text-success"><i class="bi bi-file-earmark-spreadsheet me-2"></i>Importar resultados</strong><div class="small text-muted">La fecha y el periodo seleccionados se aplican a todas las filas. Carga la plantilla del sistema o el registro individual SAIRC (.xls); los archivos SAIRC mostrarán una vista previa por paciente y DNI antes de guardar.</div></div>
  <form method="GET" action="{{ route('laboratory.orders.import-template') }}" class="col-lg-6 row g-2 align-items-end">
   <div class="col-sm-4"><label class="form-label filter-label" for="template-period">Plantilla</label><select id="template-period" name="period" class="form-select" required><option value="M">Mensual (M)</option><option value="B">Bimestral (B)</option><option value="T">Trimestral (T)</option><option value="S">Semestral (S)</option></select></div>
   <div class="col-sm-4"><label class="form-label filter-label" for="template-date">Fecha de toma</label><input id="template-date" type="date" name="sampled_at" value="{{ request('date', now()->toDateString()) }}" class="form-control" required></div>
   <div class="col-sm-4"><button class="btn btn-outline-success w-100"><i class="bi bi-download me-1"></i>Descargar plantilla</button></div>
  </form>
  <form method="POST" action="{{ route('laboratory.orders.import') }}" enctype="multipart/form-data" class="col-lg-6 row g-2 align-items-end">@csrf
   <div class="col-sm-5"><label class="form-label filter-label" for="laboratory-import-file">Archivo de resultados</label><input id="laboratory-import-file" type="file" name="file" accept=".csv,.txt,.xlsx,.xls" class="form-control" required></div>
   <div class="col-sm-3"><label class="form-label filter-label" for="laboratory-import-date">Fecha de toma</label><input id="laboratory-import-date" type="date" name="sampled_at" value="{{ request('date', now()->toDateString()) }}" class="form-control" required></div>
   <div class="col-sm-2"><label class="form-label filter-label" for="laboratory-import-period">Periodo</label><select id="laboratory-import-period" name="period" class="form-select" required><option value="" selected disabled>Elegir</option><option value="M">Mensual</option><option value="B">Bimensual</option><option value="T">Trimestral</option><option value="S">Semestral</option></select></div>
   <div class="col-sm-2"><button class="btn btn-success w-100"><i class="bi bi-upload me-1"></i>Revisar</button></div>
  </form>
 </div></div></div>
 @endcan
 <div class="card filter-card mb-4">
  <div class="card-body">
   <form class="row g-2 align-items-end" x-ref="filters">
    <div class="col-xl-4 col-md-6">
     <label for="laboratory-query" class="form-label filter-label">Paciente</label>
     <input id="laboratory-query" name="q" value="{{ request('q') }}" class="form-control" placeholder="Buscar paciente..." @input.debounce.400ms="applyFilters()">
    </div>
    <div class="col-xl-2 col-md-3">
     <label for="laboratory-date" class="form-label filter-label">Fecha</label>
      <input id="laboratory-date" x-ref="exactDate" type="date" name="date" value="{{ request('date') }}" class="form-control" @change="if($event.target.value) $refs.month.value=''; applyFilters()">
    </div>
    <div class="col-xl-2 col-md-3">
     <label for="laboratory-month" class="form-label filter-label">Mes</label>
      <input id="laboratory-month" x-ref="month" type="month" name="month" value="{{ request('month', request('date') ? '' : now()->format('Y-m')) }}" class="form-control" @change="if($event.target.value) $refs.exactDate.value=''; applyFilters()">
    </div>
    <div class="col-xl-2 col-md-3">
     <label for="laboratory-sequence" class="form-label filter-label">Secuencia</label>
     <select id="laboratory-sequence" name="sequence" class="form-select" @change="applyFilters()">
      <option value="">Todas las secuencias</option>
      <option value="L-M-V" @selected(request('sequence') === 'L-M-V')>L-M-V</option>
      <option value="M-J-S" @selected(request('sequence') === 'M-J-S')>M-J-S</option>
     </select>
    </div>
    <div class="col-xl-2 col-md-4">
     <label for="laboratory-period" class="form-label filter-label">Periodo</label>
     <select id="laboratory-period" name="period" class="form-select" @change="applyFilters()"><option value="">Todos los periodos</option>@foreach(['M'=>'Mensual','B'=>'Bimensual','T'=>'Trimestral','S'=>'Semestral'] as $key=>$label)<option value="{{ $key }}" @selected(request('period')===$key)>{{ $label }}</option>@endforeach</select>
    </div>
    <div class="col-xl-1 col-md-4">
     <label for="laboratory-status" class="form-label filter-label">Estado</label>
     <select id="laboratory-status" name="status" class="form-select" @change="applyFilters()"><option value="">Todos</option><option value="pending" @selected(request('status')==='pending')>Pendiente</option><option value="completed" @selected(request('status')==='completed')>Completado</option></select>
    </div>
    <div class="col-xl-1 col-md-4"><a href="{{ route('laboratory.results.index') }}" class="btn btn-outline-secondary w-100" title="Limpiar filtros" aria-label="Limpiar filtros"><i class="bi bi-x-lg"></i></a></div>
   </form>
  </div>
 </div>
  @can('laboratory.results.update')
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
   <small class="text-muted">Generará resultados faltantes en las {{ $orders->total() }} órdenes que coinciden con los filtros.</small>
   <form method="POST" action="{{ route('laboratory.results.bulk-generate-missing') }}" onsubmit="return confirm('¿Generar los resultados faltantes de todas las órdenes filtradas? Los resultados importados o escritos se conservarán.')">
    @csrf
    @foreach(request()->only(['q', 'date', 'month', 'period', 'status', 'sequence']) as $key => $value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach
    <button type="submit" class="btn btn-primary rounded-pill px-4"><i class="bi bi-magic me-2"></i>Generar faltantes en lote</button>
   </form>
  </div>
  @endcan
  <form method="POST" action="{{ route('laboratory.results.bulk-pdf') }}">@csrf
 <template x-if="selectAllFiltered"><input type="hidden" name="select_all_filtered" value="1"></template>
 @foreach(request()->only(['q', 'date', 'month', 'period', 'status', 'sequence']) as $key => $value)
  <input type="hidden" name="{{ $key }}" value="{{ $value }}" :disabled="!selectAllFiltered">
 @endforeach
 <div class="bulkbar mb-3 flex-wrap gap-2" x-show="selected.length" x-cloak>
  <strong x-text="selectAllFiltered ? `{{ $allFilteredOrderIds->count() }} órdenes seleccionadas (todas las páginas)` : `${selected.length} órdenes seleccionadas`"></strong>
  <div class="d-flex flex-wrap gap-2 align-items-center">
   @can('laboratory.results.update')
   <label for="bulkLaboratoryDate" class="small fw-bold mb-0">Nueva fecha</label>
   <input id="bulkLaboratoryDate" type="date" name="sampled_at" class="form-control form-control-sm" style="width:155px" value="{{ old('sampled_at', now()->toDateString()) }}">
   <button class="btn btn-warning btn-sm fw-semibold" type="submit" formaction="{{ route('laboratory.results.bulk-update') }}" name="_method" value="PATCH" formtarget="_self" onclick="return confirm('¿Cambiar la fecha de todos los laboratorios seleccionados?')"><i class="bi bi-calendar-event me-1"></i>Cambiar fecha</button>
   @endcan
   <button class="btn btn-light btn-sm" type="submit" formtarget="_blank"><i class="bi bi-printer me-2"></i>Imprimir en bloque</button>
  </div>
 </div>
  <div class="small text-muted mb-2"><span class="result-highlight-legend me-1" aria-hidden="true"></span>Resultado actualizado desde el Excel</div>
  <div class="card table-card"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th><input type="checkbox" aria-label="Seleccionar todos los resultados filtrados" :checked="selectAllFiltered || selected.length === {{ $orders->count() }}" @change="selectAllFiltered=$event.target.checked; selected=$event.target.checked?@js($orders->pluck('id')->map(fn($id)=>(string)$id)):[]"></th><th>Paciente</th><th>Fecha</th><th>Avance</th><th>UPOST</th><th>UREA pre</th><th>Hematocrito</th>@if($showTgoTgpColumns)<th>TGO</th><th>TGP</th>@endif<th>Hemoglobina</th><th>Cloro</th><th>Sodio</th><th>Potasio</th><th>Calcio total</th><th>Fósforo</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead><tbody>
 @forelse($orders as $order) @php($visibleItems=$order->items->reject(fn($item)=>$order->period==='T'&&in_array($item->test?->name,$testsExcludedFromTrimestral,true))) @php($done=$visibleItems->whereNotNull('completed_at')->count())
 <tr><td><input name="order_ids[]" value="{{ $order->id }}" type="checkbox" x-model="selected"></td><td><div class="patient-name">{{ $order->patient_name }}</div><small>DNI {{ $order->patient?->dni ?: '—' }} · H.C. {{ $order->patient?->medical_history_number ?: '—' }}</small></td><td>{{ $order->sampled_at?->format('d/m/Y') ?: $order->created_at->format('d/m/Y') }}</td><td><strong>{{ $done }}/{{ $visibleItems->count() }}</strong><div class="progress"><div class="progress-bar" style="width:{{ $visibleItems->count() ? $done/$visibleItems->count()*100 : 0 }}%"></div></div></td>
 @foreach(['Urea post diálisis','Urea pre diálisis','Hematocrito','Aspartato aminotransferasa (AST/TGO)','Alanina aminotransferasa (ALT/TGP)','Hemoglobina'] as $quickTestName)
  @if($showTgoTgpColumns || ! in_array($quickTestName, $testsExcludedFromTrimestral, true))
  @php($quickItem=$order->items->first(fn($item)=>$item->test?->name===$quickTestName && (!in_array($quickTestName, $testsExcludedFromTrimestral, true) || in_array($order->period, ["B", "S"], true))))
 <td>@if($quickItem)<div class="quick-result" data-url="{{ route('laboratory.results.quick-update',$order) }}" data-item="{{ $quickItem->id }}" data-test="{{ $quickTestName }}"><input class="form-control form-control-sm quick-result-input {{ $quickItem->is_highlighted ? 'result-highlighted' : '' }}" type="text" inputmode="decimal" value="{{ $quickItem->result_value }}" aria-label="{{ $quickTestName }} para {{ $order->patient_name }}" title="{{ $quickItem->is_highlighted ? 'Resultado actualizado desde el Excel' : 'Se guarda automáticamente al salir del campo' }}"><span class="quick-result-status" aria-live="polite"></span></div>@else<span class="text-muted">—</span>@endif</td>
  @endif
 @endforeach
 @foreach(['Cloro','Sodio','Potasio','Calcio total','Fósforo inorgánico (fosfato)'] as $quickTestName)
  @php($quickItem=$order->items->first(fn($item)=>$item->test?->name===$quickTestName))
 <td>@if($quickItem)<div class="quick-result" data-url="{{ route('laboratory.results.quick-update',$order) }}" data-item="{{ $quickItem->id }}" data-test="{{ $quickTestName }}"><input class="form-control form-control-sm quick-result-input {{ $quickItem->is_highlighted ? 'result-highlighted' : '' }}" type="text" inputmode="decimal" value="{{ $quickItem->result_value }}" aria-label="{{ $quickTestName }} para {{ $order->patient_name }}" title="{{ $quickItem->is_highlighted ? 'Resultado actualizado desde el Excel' : 'Se guarda automáticamente al salir del campo' }}"><span class="quick-result-status" aria-live="polite"></span></div>@else<span class="text-muted">—</span>@endif</td>
 @endforeach
 <td class="text-nowrap"><span class="status {{ $order->status }}">{{ $order->status==='completed'?'Completado':'Pendiente' }}</span></td><td class="text-end text-nowrap"><a href="{{ route('laboratory.results.show',$order) }}" class="btn btn-sm btn-outline-success" title="Ver y actualizar"><i class="bi bi-pencil-square"></i></a> <a target="_blank" href="{{ route('laboratory.results.pdf',$order) }}" class="btn btn-sm btn-outline-dark" title="PDF"><i class="bi bi-file-earmark-pdf"></i></a></td></tr>
 @empty<tr><td colspan="{{ $showTgoTgpColumns ? 17 : 15 }}" class="text-center py-5 text-muted">No hay órdenes para mostrar.</td></tr>@endforelse
 </tbody></table></div></div></form><div class="mt-3">{{ $orders->links() }}</div>
</div>
<script>
document.querySelectorAll('.quick-result-input').forEach((input) => {
    if (input.closest('.quick-result')?.dataset.test === 'Hemoglobina') return;
    let savedValue = input.value;
    const save = async () => {
        if (input.value === savedValue) return;
        const wrapper = input.closest('.quick-result');
        const status = wrapper.querySelector('.quick-result-status');
        status.textContent = 'Guardando…';
        input.disabled = true;
        try {
            const response = await fetch(wrapper.dataset.url, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ item_id: wrapper.dataset.item, value: input.value }),
            });
            if (!response.ok) throw new Error('No se pudo guardar');
            const data = await response.json();
            savedValue = data.value ?? '';
            input.value = savedValue;
            input.classList.remove('result-highlighted');
            if (data.hemoglobin) {
                const hemoglobinInput = document.querySelector(`.quick-result[data-item="${data.hemoglobin.item_id}"] .quick-result-input`);
                if (hemoglobinInput) {
                    hemoglobinInput.value = data.hemoglobin.value ?? '';
                    hemoglobinInput.classList.remove('result-highlighted');
                }
            }
            status.textContent = 'Guardado';
            input.classList.remove('is-invalid');
            input.classList.add('is-valid');
            setTimeout(() => { status.textContent = ''; input.classList.remove('is-valid'); }, 1600);
        } catch (error) {
            status.textContent = 'Error al guardar';
            input.classList.add('is-invalid');
        } finally {
            input.disabled = false;
        }
    };
    input.addEventListener('blur', save);
});

document.querySelectorAll('.quick-result[data-test="Hematocrito"]').forEach((hematocritWrapper) => {
    const hematocritInput = hematocritWrapper.querySelector('.quick-result-input');
    const row = hematocritWrapper.closest('tr');
    const hemoglobinWrapper = row?.querySelector('.quick-result[data-test="Hemoglobina"]');
    const hemoglobinInput = hemoglobinWrapper?.querySelector('.quick-result-input');
    if (!hematocritInput || !hemoglobinInput) return;

    const calculateHemoglobin = () => {
        const rawHematocrit = hematocritInput.value.trim().replace(',', '.');
        if (rawHematocrit === '') {
            hemoglobinInput.value = '';
        } else if (Number.isFinite(Number(rawHematocrit))) {
            hemoglobinInput.value = (Math.round((Number(rawHematocrit) / 3) * 10) / 10).toFixed(1);
        } else {
            return;
        }
    };

    hematocritInput.addEventListener('input', calculateHemoglobin);
    hematocritInput.addEventListener('change', calculateHemoglobin);
});
</script>
@can('laboratory.results.update')
<form method="POST" action="{{ route('laboratory.results.remove-empty-by-date') }}" class="mb-3 d-flex flex-wrap gap-2 align-items-end">
 @csrf
 @method('DELETE')
 <div><label for="delete-empty-laboratory-from" class="form-label filter-label mb-1">Desde</label><input id="delete-empty-laboratory-from" type="date" name="from" value="{{ request('from', request('date')) }}" class="form-control" required></div>
 <div><label for="delete-empty-laboratory-to" class="form-label filter-label mb-1">Hasta</label><input id="delete-empty-laboratory-to" type="date" name="to" value="{{ request('to', request('date')) }}" class="form-control" required></div>
 <button class="btn btn-outline-danger rounded-pill px-4" onclick="return confirm('¿Enviar a la papelera las órdenes vacías dentro del rango? Podrás restaurarlas desde la papelera.')"><i class="bi bi-calendar-range me-2"></i>Enviar vacías a papelera</button>
 <span class="small text-muted">Las órdenes pueden restaurarse desde la papelera.</span>
</form>
<form method="POST" action="{{ route('laboratory.results.remove-incomplete-by-date-range') }}" class="mb-4 d-flex flex-wrap gap-2 align-items-end">
 @csrf
 @method('DELETE')
 <div><label for="delete-incomplete-laboratory-from" class="form-label filter-label mb-1">Eliminar órdenes incompletas desde</label><input id="delete-incomplete-laboratory-from" type="date" name="from" value="{{ request('from', request('date')) }}" class="form-control" required></div>
 <div><label for="delete-incomplete-laboratory-to" class="form-label filter-label mb-1">Hasta</label><input id="delete-incomplete-laboratory-to" type="date" name="to" value="{{ request('to', request('date')) }}" class="form-control" required></div>
 <button class="btn btn-danger rounded-pill px-4" onclick="return confirm('Esto enviará a la papelera las órdenes incompletas del rango. Sus resultados parciales se conservarán y podrás restaurarlas. Las órdenes completas o vinculadas a datos clínicos se conservarán. ¿Continuar?')"><i class="bi bi-trash3 me-2"></i>Incompletas a papelera</button>
 <span class="small text-muted">Conserva los resultados parciales para poder recuperarlos.</span>
 <a href="{{ route('laboratory.orders.trash-index') }}" class="btn btn-outline-success rounded-pill px-4"><i class="bi bi-archive me-2"></i>Abrir papelera</a>
</form>
<form method="POST" action="{{ route('laboratory.results.remove-duplicates') }}" class="mb-3">
 @csrf
 @method('DELETE')
 @foreach(request()->only(['date', 'month', 'period', 'sequence']) as $key => $value)
  <input type="hidden" name="{{ $key }}" value="{{ $value }}">
 @endforeach
 <button class="btn btn-outline-danger rounded-pill px-4" onclick="return confirm('Se buscarán órdenes repetidas por paciente, fecha de toma y periodo en el alcance indicado. Si no elegiste fecha, se limitará al mes actual. Las copias vacías sin vínculos irán a la papelera y podrán restaurarse. ¿Continuar?')">
  <i class="bi bi-files me-2"></i>Duplicados a papelera
 </button>
 <span class="small text-muted ms-2">
  @if(request('date'))
   Solo fecha {{ \Carbon\Carbon::parse(request('date'))->format('d/m/Y') }}
  @else
   Mes actual
  @endif
  · paciente, fecha y periodo.
 </span>
</form>
<form method="POST" action="{{ route('laboratory.results.remove-wrong-sequence') }}" class="mb-4">
 @csrf
 @method('DELETE')
 @if(request('date'))
  <input type="hidden" name="date" value="{{ request('date') }}">
  @php($filteredDateSequence = match(\Carbon\CarbonImmutable::parse(request('date'))->dayOfWeekIso) { 1, 3, 5 => 'L-M-V', 2, 4, 6 => 'M-J-S', default => null })
  <button class="btn btn-outline-warning rounded-pill px-4" @disabled(!$filteredDateSequence) onclick="return confirm('¿Enviar a la papelera las órdenes vacías del {{ \Carbon\Carbon::parse(request('date'))->format('d/m/Y') }} cuyo paciente no pertenece a la secuencia {{ $filteredDateSequence ?? 'asignada' }}? Las órdenes con resultados o vínculos clínicos se conservarán.')">
   <i class="bi bi-calendar2-x me-2"></i>Eliminar fuera de secuencia
  </button>
  <span class="small text-muted ms-2">{{ $filteredDateSequence ? 'Fecha '.\Carbon\Carbon::parse(request('date'))->format('d/m/Y').' · secuencia esperada: '.$filteredDateSequence : 'Los domingos no tienen secuencia asignada.' }}</span>
 @else
  <button class="btn btn-outline-warning rounded-pill px-4" type="button" disabled><i class="bi bi-calendar2-x me-2"></i>Eliminar fuera de secuencia</button>
  <span class="small text-muted ms-2">Selecciona primero una fecha en el filtro.</span>
 @endif
</form>
@endcan
@can('laboratory.results.update')
<div class="modal fade" id="digitalSealModal" tabindex="-1" aria-labelledby="digitalSealTitle" aria-hidden="true">
 <div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 shadow"><div class="modal-header"><h5 class="modal-title" id="digitalSealTitle">Mi sello digital</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
 <form method="POST" action="{{ route('laboratory.profile.digital-seal.update') }}" enctype="multipart/form-data">@csrf @method('PUT')<div class="modal-body">
  @if(auth()->user()->digital_seal_path)<div class="text-center border rounded-3 p-3 mb-3 bg-light"><img src="{{ Storage::disk('public')->url(auth()->user()->digital_seal_path) }}" alt="Sello digital actual" style="max-width:260px;max-height:130px;object-fit:contain"><div class="small text-success mt-2"><i class="bi bi-check-circle me-1"></i>Sello configurado</div></div>@endif
  <label for="digital_seal" class="form-label fw-semibold">Imagen del sello</label><input id="digital_seal" type="file" name="digital_seal" class="form-control" accept="image/png,image/jpeg,image/webp" required><div class="form-text">Formatos PNG, JPG o WEBP. Tamaño máximo: 2 MB. La imagen aparecerá en los informes que valides.</div>
 </div><div class="modal-footer">@if(auth()->user()->digital_seal_path)<button type="submit" form="deleteDigitalSeal" class="btn btn-outline-danger me-auto">Eliminar sello</button>@endif<button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-success">Guardar sello</button></div></form>
 @if(auth()->user()->digital_seal_path)<form id="deleteDigitalSeal" method="POST" action="{{ route('laboratory.profile.digital-seal.destroy') }}">@csrf @method('DELETE')</form>@endif
 </div></div>
</div>
@endcan
<style>.fissal-index{--green:#087f5b}.overline{font-size:11px;letter-spacing:2px;color:var(--green);font-weight:800}.fissal-index h2{font-weight:800;color:#163d35}.filter-card,.table-card{border:0;border-radius:16px;box-shadow:0 8px 28px #183f3512}.filter-label{color:#52736c;font-size:10px;font-weight:800;letter-spacing:.06em;margin-bottom:4px;text-transform:uppercase}.table thead th{background:#f1f7f5;color:#52736c;font-size:11px;text-transform:uppercase;padding:14px;border:0}.table td{padding:15px 12px;border-color:#edf2f0}.patient-name{font-weight:750;color:#183f37}.table small{color:#82958f}.order-id{display:inline-block;padding:4px 8px;border-radius:7px;background:#eef2f1;color:#52635e;font-size:12px;font-weight:750;font-variant-numeric:tabular-nums}.period{display:inline-grid;place-items:center;width:30px;height:30px;border-radius:9px;background:#e0f4ed;color:var(--green);font-weight:800;margin-right:5px}.progress{height:4px;margin-top:5px;width:80px}.progress-bar{background:var(--green)}.status{padding:5px 9px;border-radius:20px;font-size:11px;font-weight:700}.status.completed{background:#dff5e9;color:#18794e}.status.pending{background:#fff0d4;color:#9a6400}.quick-result{min-width:100px}.quick-result-input{min-width:80px;font-variant-numeric:tabular-nums}.quick-result-input.result-highlighted{background-color:#fff2cc!important;border-color:#e5bd36!important;box-shadow:inset 0 0 0 1px #e5bd36}.result-highlight-legend{display:inline-block;width:14px;height:14px;vertical-align:-2px;background:#fff2cc;border:1px solid #e5bd36;border-radius:3px}.quick-result-status{font-size:10px;white-space:nowrap;color:#52736c}.bulkbar{background:linear-gradient(90deg,#07684c,#07966b);color:white;padding:12px 18px;border-radius:12px;display:flex;justify-content:space-between;align-items:center}</style>
@endsection
