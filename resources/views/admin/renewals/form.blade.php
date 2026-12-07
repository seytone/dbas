@extends('layouts.admin')
@section('content')
	@php
		$editing = $renewal->exists;
		$documentRef = old('document_ref', $renewal->sale_id ? 'sale:' . $renewal->sale_id : ($renewal->administrative_document_id ? 'doc:' . $renewal->administrative_document_id : ''));
	@endphp
	<div class="row mb-3">
		<div class="col-md-8"><h1>{{ $editing ? 'Editar Renovación' : 'Nueva Renovación' }}</h1></div>
		<div class="col-md-4 text-right">
			<a href="{{ $editing ? route('admin.renewals.show', $renewal) : route('admin.renewals.index') }}" class="btn btn-secondary"><i class="fa fa-arrow-left mr-1"></i> Cancelar</a>
		</div>
	</div>

	<form action="{{ $editing ? route('admin.renewals.update', $renewal) : route('admin.renewals.store') }}" method="POST">
		@csrf
		@if($editing) @method('PUT') @endif
		<div class="card mb-3"><div class="card-body">
			<h6 class="text-muted">CLIENTE</h6>
			<div class="form-group">
				<label for="client_id"><b>Cliente *</b></label>
				<select name="client_id" id="client_id">
					<option value="">Busca por nombre o RIF...</option>
					@foreach($clients as $c)
						<option value="{{ $c->id }}" {{ old('client_id', $renewal->client_id) == $c->id ? 'selected' : '' }}>{{ $c->getIdentification() }}</option>
					@endforeach
				</select>
				<a href="#" id="toggle-new-client"><small><i class="fa fa-user-plus"></i> El cliente no está registrado</small></a>
			</div>
			<div class="row {{ old('new_client_document') || old('new_client_title') ? '' : 'd-none' }}" id="new-client">
				<div class="col-md-3 form-group"><label>Nombre / Razón social *</label><input type="text" name="new_client_title" class="form-control" value="{{ old('new_client_title') }}" maxlength="100"></div>
				<div class="col-md-3 form-group"><label>RIF / Cédula *</label><input type="text" name="new_client_document" class="form-control" value="{{ old('new_client_document') }}" maxlength="20"></div>
				<div class="col-md-3 form-group"><label>Correo</label><input type="email" name="new_client_email" class="form-control" value="{{ old('new_client_email') }}" maxlength="100"></div>
				<div class="col-md-3 form-group"><label>Teléfono</label><input type="text" name="new_client_phone" class="form-control" value="{{ old('new_client_phone') }}" maxlength="30"></div>
			</div>

			<h6 class="text-muted mt-2">VENTA DE REFERENCIA</h6>
			<div class="row">
				<div class="col-md-4 form-group">
					<label for="document_ref"><b>Documento en la plataforma</b></label>
					<select name="document_ref" id="document_ref" class="form-control" data-selected="{{ $documentRef }}">
						<option value="">— Ninguno —</option>
						{{-- Se conserva aunque falle la carga de documentos del cliente. --}}
						@if($documentRef)
							<option value="{{ $documentRef }}" selected>{{ $renewal->document_label ?: 'Documento asociado' }}</option>
						@endif
					</select>
					<small class="text-muted">Facturas y notas del cliente seleccionado.</small>
				</div>
				<div class="col-md-4 form-group">
					<label for="external_document"><b>Nro. de documento externo</b></label>
					<input type="text" name="external_document" id="external_document" class="form-control" value="{{ old('external_document', $renewal->external_document) }}" maxlength="100" placeholder="Ej. FACTURA #974">
					<small class="text-muted">Solo si la venta no se generó en el sistema.</small>
				</div>
				<div class="col-md-4 form-group">
					<label for="trello"><b>Enlace de Trello</b></label>
					<input type="url" name="trello" id="trello" class="form-control" value="{{ old('trello', $renewal->trello) }}" maxlength="500" placeholder="https://trello.com/...">
				</div>
			</div>

			<h6 class="text-muted mt-2">PRODUCTO</h6>
			<div class="row">
				<div class="col-md-6 form-group">
					<label for="product_id"><b>Producto del catálogo</b></label>
					<select name="product_id" id="product_id">
						<option value="">Opcional: busca para autollenar...</option>
						@foreach($products as $p)
							<option value="{{ $p->id }}" {{ old('product_id', $renewal->product_id) == $p->id ? 'selected' : '' }}>{{ $p->code }} - {{ $p->title }}</option>
						@endforeach
					</select>
				</div>
				<div class="col-md-6 form-group">
					<label for="product_title"><b>Producto *</b></label>
					<input type="text" name="product_title" id="product_title" class="form-control" value="{{ old('product_title', $renewal->product_title) }}" maxlength="190" required>
				</div>
				<div class="col-md-6 form-group">
					<label for="brand_id"><b>Marca *</b></label>
					<select name="brand_id" id="brand_id" class="form-control" required>
						<option value="">Selecciona...</option>
						@foreach($brands as $b)
							<option value="{{ $b->id }}" {{ old('brand_id', $renewal->brand_id) == $b->id ? 'selected' : '' }}>{{ $b->title }}</option>
						@endforeach
					</select>
				</div>
				<div class="col-md-6 form-group">
					<label for="quantity"><b>Cantidad *</b></label>
					<input type="number" name="quantity" id="quantity" class="form-control" value="{{ old('quantity', $renewal->quantity) }}" min="1" max="100000" required>
				</div>
			</div>

			<h6 class="text-muted mt-2">VIGENCIA</h6>
			<div class="row">
				<div class="col-md-4 form-group">
					<label for="dispatched_at"><b>Fecha de despacho *</b></label>
					<input type="date" name="dispatched_at" id="dispatched_at" class="form-control" value="{{ old('dispatched_at', optional($renewal->dispatched_at)->toDateString()) }}" required>
				</div>
				<div class="col-md-4 form-group">
					<label for="term_years"><b>Vigencia *</b></label>
					<select name="term_years" id="term_years" class="form-control" required>
						@for($y = 1; $y <= 10; $y++)
							<option value="{{ $y }}" {{ old('term_years', $renewal->term_years) == $y ? 'selected' : '' }}>{{ $y }} {{ $y === 1 ? 'año' : 'años' }}</option>
						@endfor
					</select>
				</div>
				<div class="col-md-4 form-group">
					<label for="renews_at"><b>Fecha de renovación *</b></label>
					<input type="date" name="renews_at" id="renews_at" class="form-control" value="{{ old('renews_at', optional($renewal->renews_at)->toDateString()) }}" required>
					<small class="text-muted">Se calcula sola; puedes ajustarla.</small>
				</div>
			</div>
			<div class="form-group mb-0">
				<label for="notes"><b>Observaciones</b></label>
				<textarea name="notes" id="notes" class="form-control" maxlength="5000" style="min-height: 90px;">{{ old('notes', $renewal->notes) }}</textarea>
			</div>
		</div></div>
		<button type="submit" class="btn btn-success btn-lg mb-4"><i class="fa fa-save mr-2"></i>Guardar</button>
	</form>
@endsection
@section('scripts')
@parent
@php
	$productsForJs = $products->keyBy('id')->map(function ($p) {
		return ['title' => $p->title, 'brand_id' => $p->brand_id];
	});
@endphp
<script>
$(function() {
	var products = @json($productsForJs);
	var documents = {};

	// ---- Producto: autollena nombre y marca ----
	var productSelect = $('#product_id').selectize({
		onChange: function(id) {
			if (!products[id]) return;
			$('#product_title').val(products[id].title);
			$('#brand_id').val(products[id].brand_id);
		}
	})[0].selectize;

	// ---- Fecha de renovación = despacho + vigencia ----
	function calculateRenewal() {
		var parts = ($('#dispatched_at').val() || '').split('-');
		if (parts.length !== 3) return;
		var year = parseInt(parts[0], 10) + parseInt($('#term_years').val(), 10);
		var lastDay = new Date(year, parseInt(parts[1], 10), 0).getDate();
		var day = Math.min(parseInt(parts[2], 10), lastDay); // 29 de febrero
		$('#renews_at').val(year + '-' + parts[1] + '-' + ('0' + day).slice(-2));
	}
	$('#dispatched_at, #term_years').on('change', calculateRenewal);

	// ---- Documentos de venta del cliente ----
	function loadDocuments(clientId, selected) {
		var $select = $('#document_ref');
		var current = $select.find('option:selected').text();
		if (!selected) $select.find('option:not(:first)').remove();
		documents = {};
		if (!clientId) return;

		$.getJSON("{{ route('admin.renewals.documents', [], false) }}", { client_id: clientId }).done(function(list) {
			// Llegó tarde: el usuario ya cambió de cliente.
			if (clientSelect.getValue() !== clientId) return;
			$select.find('option:not(:first)').remove();
			list.forEach(function(doc) {
				documents[doc.value] = doc;
				$select.append($('<option>').val(doc.value).text(doc.text));
			});
			if (selected && !documents[selected]) $select.append($('<option>').val(selected).text(current));
			$select.val(selected || '');
		});
	}

	$('#document_ref').on('change', function() {
		var doc = documents[this.value];
		if (!doc) return;
		$('#external_document').val('');
		$('#dispatched_at').val(doc.date);
		calculateRenewal();
		if (/^https?:\/\//i.test(doc.trello || '')) $('#trello').val(doc.trello);

		// Si la venta tiene un solo producto renovable (o uno solo en total),
		// es ese; con varios, lo elige el usuario.
		var annual = doc.products.filter(function(p) { return p.annual; });
		var line = annual.length === 1 ? annual[0] : (doc.products.length === 1 ? doc.products[0] : null);
		if (line && products[line.id]) {
			productSelect.setValue(String(line.id));
			$('#quantity').val(line.quantity);
		}
	});

	var clientSelect = $('#client_id').selectize({
		onChange: function(id) {
			if (id) $('#new-client').addClass('d-none').find('input').val('');
			loadDocuments(id, '');
		}
	})[0].selectize;

	if (clientSelect.getValue()) loadDocuments(clientSelect.getValue(), $('#document_ref').data('selected'));

	$('#toggle-new-client').on('click', function(e) {
		e.preventDefault();
		clientSelect.clear();
		$('#new-client').removeClass('d-none').find('input:first').focus();
	});
});
</script>
@endsection
