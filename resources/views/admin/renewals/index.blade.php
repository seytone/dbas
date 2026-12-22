@extends('layouts.admin')
@section('content')
	@php $pendingView = $filters['view'] === 'pending'; @endphp
	<div class="row mb-2">
		<div class="col-md-6"><h1>Renovaciones</h1></div>
		<div class="col-md-6 text-md-right">
			<a class="btn btn-success" href="{{ route('admin.renewals.create') }}">
				<i class="fa fa-fw fa-plus mr-2 d-inline"></i>Nueva Renovación
			</a>
		</div>
		<div class="col-12"><hr></div>
	</div>
	<form method="GET" action="{{ route('admin.renewals.index') }}" class="card" id="filters-form">
		{{-- Va antes de los botones de vista: si se pulsa uno, su valor llega
		     después y es el que vale. Los filtros conservan la vista actual. --}}
		<input type="hidden" name="view" value="{{ $filters['view'] }}">
		<div class="card-body pb-2">
			<div class="d-flex flex-wrap align-items-center mb-3">
				<div class="btn-group mr-3 mb-1" role="group" aria-label="Vista">
					<button type="submit" name="view" value="pending" class="btn {{ $pendingView ? 'btn-dark' : 'btn-outline-dark' }}">
						<i class="fa fa-fw fa-bell mr-1"></i>Pendientes <span class="badge badge-{{ $totals['pending'] ? 'danger' : 'light' }} ml-1">{{ $totals['pending'] }}</span>
					</button>
					<button type="submit" name="view" value="all" class="btn {{ $pendingView ? 'btn-outline-dark' : 'btn-dark' }}">
						<i class="fa fa-fw fa-list-ul mr-1"></i>Todas <span class="badge badge-light ml-1">{{ $totals['all'] }}</span>
					</button>
				</div>
				<small class="text-muted mb-1">
					@if($pendingView)
						Sin cerrar que vencen en los próximos <b>{{ $window }} días</b>, más las ya vencidas. La más urgente primero.
					@else
						Todas las renovaciones, de la más reciente a la más antigua.
					@endif
				</small>
			</div>
			<div class="form-row align-items-end">
				<div class="col-12 col-md-4 form-group">
					<label for="client">Cliente</label>
					<select id="client" name="client">
						<option value="">Todos</option>
						@foreach($clients as $c)
							<option value="{{ $c->id }}" {{ ($filters['client'] ?? '') == $c->id ? 'selected' : '' }}>{{ $c->getDisplayIdentification() }}</option>
						@endforeach
					</select>
				</div>
				<div class="col-6 col-md-3 form-group">
					<label for="brand">Marca</label>
					<select id="brand" name="brand" class="form-control">
						<option value="">Todas</option>
						@foreach($brands->where('renewals_total', '>', 0) as $brand)
							<option value="{{ $brand->id }}" {{ ($filters['brand'] ?? '') == $brand->id ? 'selected' : '' }}>{{ $brand->title }} ({{ $brand->renewals_total }})</option>
						@endforeach
						@php $empty = $brands->where('renewals_total', 0); @endphp
						@if($empty->isNotEmpty())
							<optgroup label="Sin renovaciones registradas">
								@foreach($empty as $brand)
									<option value="{{ $brand->id }}" disabled>{{ $brand->title }}</option>
								@endforeach
							</optgroup>
						@endif
					</select>
				</div>
				<div class="col-6 col-md-2 form-group">
					<label for="status">Estado</label>
					<select id="status" name="status" class="form-control">
						<option value="">Todos</option>
						@foreach(config('renewals.statuses') as $key => $status)
							<option value="{{ $key }}" {{ ($filters['status'] ?? '') === $key ? 'selected' : '' }}>{{ $status['label'] }}</option>
						@endforeach
					</select>
				</div>
				<div class="col-12 col-md-3 form-group">
					<label for="month">Mes de renovación</label>
					<input type="month" id="month" name="month" class="form-control" placeholder="AAAA-MM" value="{{ $filters['month'] ?? '' }}">
				</div>
				<div class="col-6 col-md-3 form-group">
					<label for="start_date">Renueva desde</label>
					<input type="date" id="start_date" name="start_date" class="form-control" value="{{ $filters['start_date'] ?? '' }}">
				</div>
				<div class="col-6 col-md-3 form-group">
					<label for="final_date">Renueva hasta</label>
					<input type="date" id="final_date" name="final_date" class="form-control" value="{{ $filters['final_date'] ?? '' }}">
				</div>
				<div class="col-12 col-md-6 form-group text-right">
					<a href="{{ route('admin.renewals.index', ['view' => $filters['view']]) }}" class="btn btn-default">Limpiar filtros</a>
				</div>
			</div>
		</div>
	</form>
	<div class="card">
		<div class="card-header d-flex justify-content-between align-items-center">
			<span>{{ $pendingView ? 'Pendientes por contactar' : 'Gestión de Renovaciones' }} <span class="badge badge-secondary ml-1">{{ $renewals->count() }}</span></span>
			<a href="{{ route('admin.renewals.export', array_filter($filters)) }}" class="btn btn-sm btn-default border" title="Una hoja por marca, con lo que muestra el listado">
				<i class="fa fa-file-excel-o mr-1"></i> Exportar a Excel
			</a>
		</div>
		<div class="card-body">
			@include('admin.renewals._table')
		</div>
	</div>
	@include('admin.renewals._manage_modal')
@endsection
@section('scripts')
@parent
@include('admin.renewals._table_scripts', ['order' => $pendingView ? 'asc' : 'desc'])
<script>
$(function() {
	// Los filtros se aplican al cambiar, sin botón "Filtrar".
	var timer;
	function apply(delay) {
		clearTimeout(timer);
		timer = setTimeout(function() { $('#filters-form').submit(); }, delay || 0);
	}

	// allowEmptyOption: "Todos" sigue en la lista después de elegir un cliente.
	$('#client').selectize({
		allowEmptyOption: true,
		onChange: function() { apply(); }
	});
	$('#brand, #status').on('change', function() { apply(); });
	// Las fechas cambian mientras se escribe el año (0002, 0020...): se espera
	// a que el año esté completo y a que el usuario deje de escribir.
	$('#month, #start_date, #final_date').on('change', function() {
		if (this.value === '' || parseInt(this.value.slice(0, 4), 10) >= 2000)
			apply(700);
	});
});
</script>
@endsection
