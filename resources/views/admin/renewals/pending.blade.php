@extends('layouts.admin')
@section('content')
	<div class="row mb-2">
		<div class="col-12">
			<h1>Clientes pendientes por renovar</h1>
			<p class="text-muted mb-0">
				Renovaciones sin cerrar que vencen en los próximos <b>{{ $window }} días</b>, más las que ya vencieron.
			</p>
		</div>
		<div class="col-12"><hr></div>
	</div>
	<div class="card">
		<div class="card-header">{{ $renewals->count() }} por contactar</div>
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
