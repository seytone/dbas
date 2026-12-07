{{-- Modal único de gestión: lo abre cualquier botón .btn-manage de la página. --}}
<div class="modal fade" id="manage-modal" tabindex="-1" role="dialog">
	<div class="modal-dialog" role="document">
		<form method="POST" class="modal-content" id="manage-form">
			@csrf
			<div class="modal-header">
				<h5 class="modal-title">Registrar gestión</h5>
				<button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
			</div>
			<div class="modal-body">
				<p class="text-muted" id="manage-title"></p>
				<div class="form-group">
					<label for="manage-status"><b>Estado</b></label>
					<select name="status" id="manage-status" class="form-control" required>
						@foreach(config('renewals.statuses') as $key => $status)
							<option value="{{ $key }}">{{ $status['label'] }}</option>
						@endforeach
					</select>
					<small class="text-muted">Al marcar "Renovado" se genera automáticamente el período siguiente.</small>
				</div>
				<div class="row">
					<div class="col-6 form-group">
						<label for="manage-action"><b>Acción</b></label>
						<select name="action" id="manage-action" class="form-control" required>
							@foreach(config('renewals.actions') as $key => $label)
								<option value="{{ $key }}">{{ $label }}</option>
							@endforeach
						</select>
					</div>
					<div class="col-6 form-group">
						<label for="manage-date"><b>Fecha</b></label>
						<input type="date" name="happened_at" id="manage-date" class="form-control" value="{{ \App\Models\Renewal::today()->toDateString() }}" required>
					</div>
				</div>
				<div class="form-group mb-0">
					<label for="manage-description"><b>Observaciones</b></label>
					<textarea name="description" id="manage-description" class="form-control" maxlength="2000" style="min-height: 90px;"></textarea>
				</div>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
				<button type="submit" class="btn btn-success"><i class="fa fa-save mr-1"></i> Guardar</button>
			</div>
		</form>
	</div>
</div>
{{-- El layout carga jQuery después del contenido: de ahí el window.load. --}}
<script>
window.addEventListener('load', function() {
	$(document).on('click', '.btn-manage', function() {
		$('#manage-form')[0].reset();
		$('#manage-form').attr('action', $(this).data('url'));
		$('#manage-status').val($(this).data('status'));
		$('#manage-title').text($(this).data('title'));
		$('#manage-modal').modal('show');
	});
});
</script>
