@extends('layouts.admin')
@section('content')
	<div class="row mb-2">
		<div class="col-md-8"><h1>Resúmenes de renovaciones</h1></div>
		<div class="col-md-4 text-md-right">
			@if($mine->whereNull('read_at')->isNotEmpty())
				<form method="POST" action="{{ route('admin.renewals.digests.read_all') }}">
					@csrf
					<button class="btn btn-default" type="submit">Marcar todo como leído</button>
				</form>
			@endif
		</div>
		<div class="col-12"><hr></div>
	</div>
	<div class="card">
		<div class="card-header">Historial</div>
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
	{{ $digests->links('pagination::bootstrap-4') }}
@endsection
