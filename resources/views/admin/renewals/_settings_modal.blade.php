{{-- Configuración del módulo (solo administradores). Se abre desde Resúmenes. --}}
@php
	// Con errores de validación mandan los datos enviados: una lista
	// desmarcada por completo no llega en el POST y old() no la ve.
	$settingsErrors = $errors->settings;
	$sent = $settingsErrors->any();
	$selectedUsers = $sent ? old('digest_users', []) : ($settings->digest_users ?: []);
	$selectedRoles = $sent ? old('digest_roles', []) : ($settings->digest_roles ?: []);
	$enabled = $sent ? old('digest_enabled') : $settings->digest_enabled;
@endphp
<div class="modal fade" id="settings-modal" tabindex="-1" role="dialog">
	<div class="modal-dialog modal-lg" role="document">
		<form method="POST" action="{{ route('admin.renewals.settings.update') }}" class="modal-content">
			@csrf
			@method('PUT')
			<div class="modal-header">
				<h5 class="modal-title"><i class="fa fa-cog mr-2"></i>Configuración de renovaciones</h5>
				<button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
			</div>
			<div class="modal-body">
				@if($sent)
					<div class="alert alert-danger">
						<ul class="mb-0 pl-3">
							@foreach($settingsErrors->all() as $error)
								<li>{{ $error }}</li>
							@endforeach
						</ul>
					</div>
				@endif
				<h6 class="text-uppercase text-muted">Alertas</h6>
				<div class="form-group">
					<label for="window_days"><b>Ventana de anticipación (días) *</b></label>
					<input type="number" name="window_days" id="window_days" class="form-control" style="max-width: 200px;" min="1" max="365" list="window-options" value="{{ $sent ? old('window_days') : $settings->window_days }}" required>
					<datalist id="window-options"><option value="15"><option value="20"><option value="30"></datalist>
					<small class="text-muted">Con cuántos días de antelación aparece una renovación en el panel del inicio y en la vista de pendientes.</small>
				</div>
				<hr>
				<h6 class="text-uppercase text-muted">Resumen interno</h6>
				<div class="form-group form-check">
					<input type="checkbox" name="digest_enabled" id="digest_enabled" value="1" class="form-check-input" {{ $enabled ? 'checked' : '' }}>
					<label for="digest_enabled" class="form-check-label"><b>Generar el resumen automáticamente</b></label>
				</div>
				<div class="row">
					<div class="col-md-4 form-group">
						<label for="digest_frequency"><b>Frecuencia</b></label>
						<select name="digest_frequency" id="digest_frequency" class="form-control">
							@foreach(config('renewals.frequencies') as $key => $frequency)
								<option value="{{ $key }}" {{ ($sent ? old('digest_frequency') : $settings->digest_frequency) === $key ? 'selected' : '' }}>{{ $frequency['label'] }}</option>
							@endforeach
						</select>
					</div>
					<div class="col-md-4 form-group" id="every-days">
						<label for="digest_every_days"><b>Cada cuántos días</b></label>
						<input type="number" name="digest_every_days" id="digest_every_days" class="form-control" min="1" max="365" value="{{ $sent ? old('digest_every_days') : $settings->digest_every_days }}">
					</div>
					<div class="col-md-4 form-group">
						<label for="digest_start_date"><b>A partir del</b></label>
						<input type="date" name="digest_start_date" id="digest_start_date" class="form-control" value="{{ $sent ? old('digest_start_date') : $settings->digest_start_date->toDateString() }}" required>
						<small class="text-muted">Los períodos se cuentan desde aquí. Semanal a partir de un lunes = todos los lunes.</small>
					</div>
				</div>
				<div class="row">
					<div class="col-md-6">
						<label><b>Roles destinatarios</b></label>
						@foreach($roles as $role)
							<div class="form-check">
								<input type="checkbox" class="form-check-input" name="digest_roles[]" id="role-{{ $role->id }}" value="{{ $role->id }}" {{ in_array($role->id, $selectedRoles) ? 'checked' : '' }}>
								<label class="form-check-label" for="role-{{ $role->id }}">{{ $role->name }}</label>
							</div>
						@endforeach
					</div>
					<div class="col-md-6">
						<label><b>Usuarios destinatarios</b></label>
						@foreach($users as $user)
							<div class="form-check">
								<input type="checkbox" class="form-check-input" name="digest_users[]" id="user-{{ $user->id }}" value="{{ $user->id }}" {{ in_array($user->id, $selectedUsers) ? 'checked' : '' }}>
								<label class="form-check-label" for="user-{{ $user->id }}">{{ $user->getFullname() }}</label>
							</div>
						@endforeach
					</div>
				</div>
				<small class="text-muted d-block mt-3">
					Solo aparecen roles y usuarios con acceso al módulo.
					Reciben el resumen actualmente: <b>{{ $recipients->isEmpty() ? 'nadie' : $recipients->map->getFullname()->join(', ') }}</b>.
				</small>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
				<button type="submit" class="btn btn-success"><i class="fa fa-save mr-1"></i> Guardar configuración</button>
			</div>
		</form>
	</div>
</div>
{{-- El layout carga jQuery después del contenido: de ahí el window.load. --}}
<script>
window.addEventListener('load', function() {
	function toggleDays() { $('#every-days').toggle($('#digest_frequency').val() === 'custom'); }
	$('#digest_frequency').on('change', toggleDays);
	toggleDays();
	@if($sent)
		$('#settings-modal').modal('show');
	@endif
});
</script>
