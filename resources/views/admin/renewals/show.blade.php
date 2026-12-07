@extends('layouts.admin')
@section('content')
	<div class="row mb-3">
		<div class="col-md-7">
			<h1>{{ $renewal->client_title }}</h1>
			<span class="badge badge-{{ $renewal->status_badge }}">{{ $renewal->status_label }}</span>
			@include('admin.renewals._due')
		</div>
		<div class="col-md-5 text-md-right">
			<button type="button" class="btn btn-success btn-manage" data-url="{{ route('admin.renewals.manage', $renewal) }}" data-status="{{ $renewal->status }}" data-title="{{ $renewal->client_title }} — {{ $renewal->product_title }}">
				<i class="fa fa-comments mr-1"></i> Gestionar
			</button>
			<a href="{{ route('admin.renewals.edit', $renewal) }}" class="btn btn-warning"><i class="fa fa-wrench mr-1"></i> Editar</a>
			<form action="{{ route('admin.renewals.destroy', $renewal) }}" method="POST" class="d-inline" data-confirm-msg="{{ trans('global.areYouSure') }}" data-confirm-title="Eliminar" data-confirm-icon="warning" data-confirm-yes="Sí, eliminar">
				@csrf
				@method('DELETE')
				<button type="submit" class="btn btn-danger" title="ELIMINAR"><i class="fa fa-trash"></i></button>
			</form>
			<a href="{{ route('admin.renewals.index') }}" class="btn btn-secondary">Listado</a>
		</div>
	</div>
	<div class="row">
		<div class="col-lg-5">
			<div class="card">
				<div class="card-header">Detalle</div>
				<table class="table mb-0">
					<tr><th>Renovación</th><td><b>{{ $renewal->renews_at->format('d/m/Y') }}</b></td></tr>
					<tr><th>Despacho</th><td>{{ $renewal->dispatched_at->format('d/m/Y') }}</td></tr>
					<tr><th>Vigencia</th><td>{{ $renewal->term_years }} {{ $renewal->term_years === 1 ? 'año' : 'años' }}</td></tr>
					<tr><th>Marca</th><td>{{ $renewal->brand->title }}</td></tr>
					<tr><th>Producto</th><td>{{ $renewal->product_title }}</td></tr>
					<tr><th>Cantidad</th><td>{{ $renewal->quantity }}</td></tr>
					<tr><th>Documento</th><td>{{ $renewal->document_label ?: '—' }}</td></tr>
					<tr><th>Trello</th><td>@if($renewal->trello)<a href="{{ $renewal->trello }}" target="_blank" rel="noopener">Abrir tarjeta</a>@else — @endif</td></tr>
					<tr><th>RIF / Cédula</th><td>{{ $renewal->client_document }}</td></tr>
					<tr><th>Teléfono</th><td>{{ $renewal->client->phone }}</td></tr>
					<tr><th>Correo</th><td>{{ $renewal->client->email }}</td></tr>
					@if($renewal->notes)
						<tr><th>Observaciones</th><td style="white-space: pre-line;">{{ $renewal->notes }}</td></tr>
					@endif
					@if($renewal->previous)
						<tr><th>Período anterior</th><td><a href="{{ route('admin.renewals.show', $renewal->previous) }}">{{ $renewal->previous->renews_at->format('d/m/Y') }}</a></td></tr>
					@endif
					@if($renewal->next)
						<tr><th>Período siguiente</th><td><a href="{{ route('admin.renewals.show', $renewal->next) }}">{{ $renewal->next->renews_at->format('d/m/Y') }}</a></td></tr>
					@endif
				</table>
				<div class="card-footer">
					<a href="{{ route('admin.renewals.history', ['client_id' => $renewal->client_id]) }}">Ver historial completo del cliente</a>
				</div>
			</div>
		</div>
		<div class="col-lg-7">
			<div class="card">
				<div class="card-header">Bitácora de seguimiento</div>
				<div class="table-responsive">
					<table class="table table-striped mb-0">
						<thead><tr><th>Fecha</th><th>Usuario</th><th>Acción</th><th>Observaciones</th></tr></thead>
						<tbody>
							@foreach($renewal->events as $event)
								<tr>
									<td>{{ $event->happened_at->format('d/m/Y') }}</td>
									<td>{{ $event->user ? $event->user->getFullname() : 'Sistema' }}</td>
									<td>{{ $event->action_label }}</td>
									<td style="white-space: pre-line;">{{ $event->description }}</td>
								</tr>
							@endforeach
						</tbody>
					</table>
				</div>
			</div>
		</div>
	</div>
	@include('admin.renewals._manage_modal')
@endsection
