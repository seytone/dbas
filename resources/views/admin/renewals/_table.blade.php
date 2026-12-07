{{-- Tabla de renovaciones compartida por el listado y los pendientes. --}}
<div class="table-responsive">
	<table class="table table-bordered table-striped table-hover datatable datatable-renewals">
		<thead>
			<tr>
				<th width="10"></th>
				<th>Renovación</th>
				<th>Cliente</th>
				<th>Contacto</th>
				<th>Marca</th>
				<th>Producto</th>
				<th>Cant.</th>
				<th>Documento</th>
				<th>Estado</th>
				<th width="180">&nbsp;</th>
			</tr>
		</thead>
		<tbody>
			@foreach($renewals as $renewal)
				<tr data-entry-id="{{ $renewal->id }}">
					<td></td>
					<td data-order="{{ $renewal->renews_at->toDateString() }}">
						{{ $renewal->renews_at->format('d/m/Y') }}
						@include('admin.renewals._due')
					</td>
					<td>
						<a href="{{ route('admin.renewals.history', ['client_id' => $renewal->client_id]) }}" title="Ver historial del cliente">{{ $renewal->client_title }}</a>
						<br><small class="text-muted">{{ $renewal->client_document }}</small>
					</td>
					<td>
						{{ $renewal->client->phone }}
						<br><small>{{ $renewal->client->email }}</small>
					</td>
					<td>{{ $renewal->brand->title }}</td>
					<td>{{ $renewal->product_title }}</td>
					<td>{{ $renewal->quantity }}</td>
					<td>
						{{ $renewal->document_label }}
						@if($renewal->trello)
							<a href="{{ $renewal->trello }}" target="_blank" rel="noopener" title="Abrir en Trello"><i class="fab fa-trello"></i></a>
						@endif
					</td>
					<td><span class="badge badge-{{ $renewal->status_badge }}">{{ $renewal->status_label }}</span></td>
					<td class="text-center">
						@include('admin.renewals._manage_button')
						<a class="btn btn-sm btn-primary m-1" href="{{ route('admin.renewals.show', $renewal) }}" title="VER">
							<i class="fa fa-fw fa-eye" aria-hidden="true"></i>
						</a>
						<a class="btn btn-sm btn-warning m-1" href="{{ route('admin.renewals.edit', $renewal) }}" title="EDITAR">
							<i class="fa fa-fw fa-wrench" aria-hidden="true"></i>
						</a>
					</td>
				</tr>
			@endforeach
		</tbody>
	</table>
</div>
