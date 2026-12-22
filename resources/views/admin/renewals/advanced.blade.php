@extends('layouts.admin')
@section('content')
	<div class="row mb-2">
		<div class="col-md-6"><h1>Avanzado</h1></div>
		<div class="col-md-6 text-md-right">
			@can('manage_renewals_config')
				<button type="button" class="btn btn-light border" data-toggle="modal" data-target="#settings-modal" title="Ventana de anticipación, frecuencia y destinatarios del resumen">
					<i class="fa fa-fw fa-cog mr-1"></i>Configuración
				</button>
			@endcan
		</div>
		<div class="col-12"><hr></div>
	</div>
	<div class="card">
		<div class="card-header"><i class="fas fa-fw fa-history mr-1"></i><b>Historial por cliente</b></div>
		<div class="card-body">
			<form method="GET" action="{{ route('admin.renewals.history') }}" id="history-form">
				<select name="client_id" id="history-client" placeholder="Busca un cliente por nombre o RIF...">
					<option value="">Busca un cliente por nombre o RIF...</option>
					@foreach($clients as $c)
						<option value="{{ $c->id }}">{{ $c->getDisplayIdentification() }}</option>
					@endforeach
				</select>
			</form>
			<small class="text-muted">Muestra todos sus años, productos y el resultado de cada gestión.</small>
		</div>
	</div>
	<div class="card" id="resumenes">
		<div class="card-header d-flex justify-content-between align-items-center">
			<span><i class="fas fa-fw fa-inbox mr-1"></i><b>Resúmenes de renovaciones</b></span>
			@if($mine->whereNull('read_at')->isNotEmpty())
				<form method="POST" action="{{ route('admin.renewals.digests.read_all') }}">
					@csrf
					<button class="btn btn-sm btn-default border" type="submit">Marcar todo como leído</button>
				</form>
			@endif
		</div>
		<table class="table table-hover mb-0">
			<thead><tr><th>Fecha</th><th>Renovaciones</th><th>Anticipación</th><th>Tu notificación</th><th></th></tr></thead>
			<tbody>
				@forelse($digests as $digest)
					@php $notification = $mine->get($digest->id); @endphp
					<tr>
						<td>{{ $digest->digest_date->format('d/m/Y') }}</td>
						<td>{{ $digest->items_count }}</td>
						<td>{{ $digest->window_days }} días</td>
						<td>
							@if(! $notification)
								<span class="text-muted">—</span>
							@elseif($notification->read_at)
								<span class="badge badge-success">Leída</span>
							@else
								<span class="badge badge-danger">Sin leer</span>
							@endif
						</td>
						<td class="text-right"><a class="btn btn-sm btn-primary" href="{{ route('admin.renewals.digests.show', $digest) }}">Ver detalle</a></td>
					</tr>
				@empty
					<tr><td colspan="5" class="text-muted">Todavía no se ha generado ningún resumen.</td></tr>
				@endforelse
			</tbody>
		</table>
	</div>
	{{ $digests->fragment('resumenes')->links('pagination::bootstrap-4') }}
	@can('manage_renewals_config')
		@include('admin.renewals._settings_modal')
	@endcan
@endsection
@section('scripts')
@parent
<script>
$(function() {
	$('#history-client').selectize({
		onChange: function(id) { if (id) $('#history-form').submit(); }
	});
});
</script>
@endsection
