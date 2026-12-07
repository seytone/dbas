@extends('layouts.admin')
@section('content')
	<div class="row mb-2">
		<div class="col-md-6"><h1>Renovaciones</h1></div>
		<div class="col-md-6 text-md-right">
			<a class="btn btn-success" href="{{ route('admin.renewals.create') }}">
				<i class="fa fa-fw fa-plus mr-2 d-inline"></i>Nueva Renovación
			</a>
		</div>
		<div class="col-12"><hr></div>
	</div>
	<form method="GET" action="{{ route('admin.renewals.index') }}" class="card">
		<div class="card-body pb-2">
			<div class="form-row align-items-end">
				<div class="col-6 col-md-2 form-group">
					<label for="brand">Marca</label>
					<select id="brand" name="brand" class="form-control">
						<option value="">Todas</option>
						@foreach($brands as $brand)
							<option value="{{ $brand->id }}" {{ ($filters['brand'] ?? '') == $brand->id ? 'selected' : '' }}>{{ $brand->title }}</option>
						@endforeach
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
				<div class="col-12 col-md-2 form-group">
					<label for="month">Mes</label>
					<input type="month" id="month" name="month" class="form-control" placeholder="AAAA-MM" value="{{ $filters['month'] ?? '' }}">
				</div>
				<div class="col-6 col-md-2 form-group">
					<label for="start_date">Renueva desde</label>
					<input type="date" id="start_date" name="start_date" class="form-control" value="{{ $filters['start_date'] ?? '' }}">
				</div>
				<div class="col-6 col-md-2 form-group">
					<label for="final_date">Renueva hasta</label>
					<input type="date" id="final_date" name="final_date" class="form-control" value="{{ $filters['final_date'] ?? '' }}">
				</div>
				<div class="col-12 col-md-2 form-group text-right">
					<a href="{{ route('admin.renewals.index') }}" class="btn btn-default">Limpiar</a>
					<button class="btn btn-dark" type="submit"><b>Filtrar</b></button>
				</div>
			</div>
		</div>
	</form>
	<div class="card">
		<div class="card-header">Gestión de Renovaciones</div>
		<div class="card-body">
			@include('admin.renewals._table')
		</div>
	</div>
	@include('admin.renewals._manage_modal')
@endsection
@section('scripts')
@parent
@include('admin.renewals._table_scripts')
@endsection
