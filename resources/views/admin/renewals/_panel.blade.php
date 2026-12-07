{{-- Panel del dashboard: resúmenes sin leer y renovaciones próximas. --}}
<div class="print-hidden">
	@foreach($panelUnread as $notification)
		<div class="alert alert-info d-flex justify-content-between align-items-center">
			<span>
				<i class="fas fa-bell mr-2"></i>
				Resumen de renovaciones del {{ date('d/m/Y', strtotime($notification->data['digest_date'])) }}:
				<b>{{ $notification->data['items_count'] }}</b> por gestionar.
			</span>
			<a href="{{ route('admin.renewals.digests.show', $notification->data['digest_id']) }}" class="btn btn-sm btn-info ml-3">Ver resumen</a>
		</div>
	@endforeach
	<div class="card">
		<div class="card-header d-flex justify-content-between align-items-center">
			<span>
				<b>Renovaciones próximas</b>
				<span class="badge badge-{{ $panelTotal ? 'danger' : 'success' }}">{{ $panelTotal }}</span>
				<small class="text-muted ml-1">próximos {{ $panelWindow }} días y vencidas</small>
			</span>
			<a href="{{ route('admin.renewals.pending') }}" class="btn btn-sm btn-dark text-nowrap">Ver todas</a>
		</div>
		@if($panelTotal)
			<div class="table-responsive">
				<table class="table table-sm table-hover mb-0">
					<thead>
						<tr><th class="pl-3">Renovación</th><th>Cliente</th><th>Contacto</th><th>Marca</th><th>Producto</th><th>Estado</th><th></th></tr>
					</thead>
					<tbody>
						@foreach($panelRenewals as $renewal)
							<tr>
								<td class="pl-3 text-nowrap">{{ $renewal->renews_at->format('d/m/Y') }} @include('admin.renewals._due')</td>
								<td>{{ $renewal->client_title }}</td>
								<td>{{ $renewal->client->phone }}</td>
								<td>{{ $renewal->brand->title }}</td>
								<td>{{ $renewal->product_title }}</td>
								<td><span class="badge badge-{{ $renewal->status_badge }}">{{ $renewal->status_label }}</span></td>
								<td class="text-right text-nowrap">
									@include('admin.renewals._manage_button')
									<a class="btn btn-sm btn-primary m-1" href="{{ route('admin.renewals.show', $renewal) }}" title="VER"><i class="fa fa-fw fa-eye"></i></a>
								</td>
							</tr>
						@endforeach
					</tbody>
				</table>
			</div>
			@if($panelTotal > $panelRenewals->count())
				<div class="card-footer text-muted">Se muestran las {{ $panelRenewals->count() }} más urgentes de {{ $panelTotal }}.</div>
			@endif
		@else
			<div class="card-body text-muted">No hay renovaciones por contactar.</div>
		@endif
	</div>
	@include('admin.renewals._manage_modal')
</div>
