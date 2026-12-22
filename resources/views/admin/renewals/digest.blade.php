@extends('layouts.admin')
@section('content')
	<div class="row mb-2">
		<div class="col-md-8">
			<h1>Resumen del {{ $digest->digest_date->format('d/m/Y') }}</h1>
			<p class="text-muted mb-0">{{ $digest->items_count }} renovaciones por gestionar al momento de generarse.</p>
		</div>
		<div class="col-md-4 text-md-right"><a href="{{ route('admin.renewals.advanced') }}#resumenes" class="btn btn-secondary">Volver</a></div>
		<div class="col-12"><hr></div>
	</div>
	<div class="card">
		<div class="table-responsive">
			<table class="table table-hover mb-0">
				<thead><tr><th>Renovación</th><th>Cliente</th><th>Marca</th><th>Producto</th><th>Cant.</th><th>Estado entonces</th><th>Estado actual</th><th></th></tr></thead>
				<tbody>
					@foreach($digest->items as $item)
						@php $renewal = $current->get($item['id']); $then = config('renewals.statuses.' . $item['status']); @endphp
						<tr>
							<td>{{ date('d/m/Y', strtotime($item['renews_at'])) }}</td>
							<td>{{ \App\Support\DisplayName::format($item['client']) }}</td>
							<td>{{ $item['brand'] }}</td>
							<td>{{ $item['product'] }}</td>
							<td>{{ $item['quantity'] }}</td>
							<td><span class="badge badge-{{ $then['badge'] }}">{{ $then['label'] }}</span></td>
							@if($renewal)
								<td><span class="badge badge-{{ $renewal->status_badge }}">{{ $renewal->status_label }}</span></td>
								<td><a class="btn btn-sm btn-primary" href="{{ route('admin.renewals.show', $renewal) }}" title="VER"><i class="fa fa-fw fa-eye"></i></a></td>
							@else
								<td class="text-muted">Eliminada</td><td></td>
							@endif
						</tr>
					@endforeach
				</tbody>
			</table>
		</div>
	</div>
@endsection
