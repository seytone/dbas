@extends('layouts.admin')
@section('content')
	<div class="row mb-2">
		<div class="col-md-8"><h1>Importar histórico de renovaciones</h1></div>
		<div class="col-md-4 text-md-right">
			<a href="{{ route('admin.renewals.import.template') }}" class="btn btn-default"><i class="fa fa-download mr-1"></i> Descargar plantilla</a>
		</div>
		<div class="col-12"><hr></div>
	</div>
	@isset($rows)
		@php
			$counts = $rows->countBy('result');
			$labels = ['ok' => ['Se cargará', 'success'], 'duplicate' => ['Duplicada', 'secondary'], 'error' => ['Con error', 'danger']];
			$show = function ($v) {
				// Las filas con error traen la fecha cruda: en Excel es un número de serie.
				if (is_numeric($v) && $v > 20000 && $v < 80000)
					$v = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($v);
				return $v instanceof \DateTimeInterface ? $v->format('d/m/Y') : $v;
			};
			// Resumen sobre las filas que se cargarán: cada cliente o marca nueva se crea una sola vez.
			$valid = $rows->where('result', 'ok');
			$clients = $valid->groupBy('client_key')->map->first();
			$newClients = $clients->where('new_client', true)->count();
			$newBrands = $valid->where('new_brand', true)->pluck('data.brand')->unique()->sort()->values();
			// Primero lo que requiere atención.
			$sorted = $rows->sortBy(function ($r) { return ['error' => 0, 'duplicate' => 1, 'ok' => $r['messages'] ? 2 : 3][$r['result']]; });
		@endphp
		<div class="alert alert-warning">
			<b>Vista previa: todavía no se ha guardado nada.</b>
			Se cargarán {{ $counts->get('ok', 0) }} registros. Se omitirán {{ $counts->get('duplicate', 0) }} duplicados y {{ $counts->get('error', 0) }} con errores.
			@if($clients->isNotEmpty())
				<br>Clientes: {{ $clients->count() }} distintos, {{ $clients->count() - $newClients }} ya registrados y {{ $newClients }} nuevos.
				Cada cliente nuevo se crea una sola vez, aunque aparezca en varias filas.
			@endif
			@if($newBrands->isNotEmpty())
				<br>Marcas nuevas que se crearán: {{ $newBrands->implode(', ') }}.
			@endif
		</div>
		<div class="mb-3">
			@if($counts->get('ok', 0) > 0)
				<form method="POST" action="{{ route('admin.renewals.import.confirm') }}" class="d-inline" onsubmit="this.querySelector('button').disabled = true;">
					@csrf
					<button type="submit" class="btn btn-success"><i class="fa fa-check mr-1"></i> Confirmar importación</button>
				</form>
			@endif
			<a href="{{ route('admin.renewals.import.create') }}" class="btn btn-secondary">Cancelar</a>
		</div>
		<div class="card">
			<div class="table-responsive">
				<table class="table table-sm table-hover mb-0">
					<thead><tr><th class="pl-3">Hoja / fila</th><th>Resultado</th><th>Detalle</th><th>Cliente</th><th>RIF</th><th>Marca</th><th>Producto</th><th>Despacho</th><th>Renovación</th><th>Estado</th></tr></thead>
					<tbody>
						@foreach($sorted as $row)
							<tr>
								<td class="pl-3 text-nowrap">{{ $row['sheet'] }} / {{ $row['line'] }}</td>
								<td><span class="badge badge-{{ $labels[$row['result']][1] }}">{{ $labels[$row['result']][0] }}</span></td>
								<td><small>{!! implode('<br>', array_map('e', $row['messages'])) !!}</small></td>
								<td>{{ $row['data']['client'] }}</td>
								<td>{{ $row['data']['document'] }}</td>
								<td>{{ $row['data']['brand'] }}</td>
								<td>{{ $row['data']['product'] }}</td>
								<td>{{ $show($row['data']['dispatched_at']) }}</td>
								<td>{{ $show($row['data']['renews_at']) }}</td>
								<td>{{ config('renewals.statuses.' . $row['data']['status'] . '.label', $row['data']['status']) }}</td>
							</tr>
						@endforeach
					</tbody>
				</table>
			</div>
		</div>
	@else
		<div class="card">
			<div class="card-body">
				<form method="POST" action="{{ route('admin.renewals.import.preview') }}" enctype="multipart/form-data">
					@csrf
					<div class="form-group">
						<label for="excel"><b>Archivo Excel</b></label>
						<input type="file" name="excel" id="excel" class="form-control-file" accept=".xlsx,.xls" required>
					</div>
					<button type="submit" class="btn btn-dark">Ver vista previa</button>
				</form>
				<hr>
				<ul class="mb-0 text-muted">
					<li>Obligatorios: <b>Cliente, RIF, Producto</b> y la <b>Fecha de renovación</b> (o la de despacho y la vigencia).</li>
					<li><b>Estado:</b> Sin contactar, En gestión, Renovado o No renovó. El color de la fila no se lee.</li>
					<li><b>Marca:</b> si la hoja no tiene esa columna, se usa el nombre de la hoja.</li>
					<li><b>Fechas:</b> día/mes/año.</li>
					<li>Los clientes se reconocen por su RIF o cédula; los que no existan se crean.</li>
					<li>Cargar el mismo archivo dos veces no duplica registros.</li>
				</ul>
			</div>
		</div>
	@endisset
@endsection
