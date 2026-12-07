@extends('layouts.admin')
@section('content')
	<div class="row mb-2">
		<div class="col-12"><h1>Historial por cliente</h1></div>
		<div class="col-12"><hr></div>
	</div>
	<form method="GET" action="{{ route('admin.renewals.history') }}" class="mb-3" id="history-form">
		<select name="client_id" id="history-client">
			<option value="">Busca un cliente por nombre o RIF...</option>
			@foreach($clients as $c)
				<option value="{{ $c->id }}" {{ $client && $client->id === $c->id ? 'selected' : '' }}>{{ $c->getIdentification() }}</option>
			@endforeach
		</select>
	</form>
	@if($client)
		@php $all = $years->flatten(1); @endphp
		<div class="card">
			<div class="card-body d-flex flex-wrap justify-content-between">
				<div>
					<h4 class="mb-1">{{ $client->title }}</h4>
					<span class="text-muted">{{ $client->document }} · {{ $client->phone }} · {{ $client->email }}</span>
				</div>
				<div>
					@foreach(config('renewals.statuses') as $key => $status)
						<span class="badge badge-{{ $status['badge'] }} p-2">{{ $status['label'] }}: {{ $all->where('status', $key)->count() }}</span>
					@endforeach
				</div>
			</div>
		</div>
		@foreach($years as $year => $items)
			<div class="card">
				<div class="card-header"><b>{{ $year }}</b></div>
				<div class="table-responsive">
					<table class="table table-hover mb-0">
						<thead><tr><th>Renovación</th><th>Marca</th><th>Producto</th><th>Cant.</th><th>Documento</th><th>Resultado</th><th>Última gestión</th><th></th></tr></thead>
						<tbody>
							@foreach($items as $renewal)
								@php $last = $renewal->events->first(); @endphp
								<tr>
									<td class="text-nowrap">{{ $renewal->renews_at->format('d/m/Y') }} @include('admin.renewals._due')</td>
									<td>{{ $renewal->brand->title }}</td>
									<td>{{ $renewal->product_title }}</td>
									<td>{{ $renewal->quantity }}</td>
									<td>{{ $renewal->document_label }}</td>
									<td><span class="badge badge-{{ $renewal->status_badge }}">{{ $renewal->status_label }}</span></td>
									<td>
										@if($last)
											<small>{{ $last->happened_at->format('d/m/Y') }} · {{ $last->action_label }}{{ $last->description ? ': ' . \Illuminate\Support\Str::limit($last->description, 80) : '' }}</small>
										@endif
									</td>
									<td><a class="btn btn-sm btn-primary" href="{{ route('admin.renewals.show', $renewal) }}" title="VER"><i class="fa fa-fw fa-eye"></i></a></td>
								</tr>
							@endforeach
						</tbody>
					</table>
				</div>
			</div>
		@endforeach
	@else
		<p class="text-muted">Selecciona un cliente para ver todos sus años, productos y el resultado de cada gestión.</p>
	@endif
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
