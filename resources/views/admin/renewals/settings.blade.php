@extends('layouts.admin')
@section('content')
	<div class="row mb-2">
		<div class="col-12"><h1>Configuración de renovaciones</h1></div>
		<div class="col-12"><hr></div>
	</div>
	@php
		// Con errores de validación mandan los datos enviados: una lista
		// desmarcada por completo no llega en el POST y old() no la ve.
		$sent = count(session()->getOldInput()) > 0;
		$selectedUsers = $sent ? old('digest_users', []) : ($settings->digest_users ?: []);
		$selectedRoles = $sent ? old('digest_roles', []) : ($settings->digest_roles ?: []);
		$enabled = $sent ? old('digest_enabled') : $settings->digest_enabled;
	@endphp
	<form method="POST" action="{{ route('admin.renewals.settings.update') }}">
		@csrf
		@method('PUT')
		<div class="card">
			<div class="card-header">Alertas</div>
			<div class="card-body">
				<div class="form-group mb-0">
					<label for="window_days"><b>Ventana de anticipación (días) *</b></label>
					<input type="number" name="window_days" id="window_days" class="form-control" style="max-width: 200px;" min="1" max="365" list="window-options" value="{{ old('window_days', $settings->window_days) }}" required>
					<datalist id="window-options"><option value="15"><option value="20"><option value="30"></datalist>
					<small class="text-muted">Con cuántos días de antelación aparece una renovación en el panel y en Pendientes.</small>
				</div>
			</div>
		</div>
		<div class="card">
			<div class="card-header">Resumen interno</div>
			<div class="card-body">
				<div class="form-group form-check">
					<input type="checkbox" name="digest_enabled" id="digest_enabled" value="1" class="form-check-input" {{ $enabled ? 'checked' : '' }}>
					<label for="digest_enabled" class="form-check-label"><b>Generar el resumen automáticamente</b></label>
				</div>
				<div class="row">
					<div class="col-md-4 form-group">
						<label for="digest_frequency"><b>Frecuencia</b></label>
						<select name="digest_frequency" id="digest_frequency" class="form-control">
							@foreach(config('renewals.frequencies') as $key => $frequency)
								<option value="{{ $key }}" {{ old('digest_frequency', $settings->digest_frequency) === $key ? 'selected' : '' }}>{{ $frequency['label'] }}</option>
							@endforeach
						</select>
					</div>
					<div class="col-md-4 form-group" id="every-days">
						<label for="digest_every_days"><b>Cada cuántos días</b></label>
						<input type="number" name="digest_every_days" id="digest_every_days" class="form-control" min="1" max="365" value="{{ old('digest_every_days', $settings->digest_every_days) }}">
					</div>
					<div class="col-md-4 form-group">
						<label for="digest_start_date"><b>A partir del</b></label>
						<input type="date" name="digest_start_date" id="digest_start_date" class="form-control" value="{{ old('digest_start_date', $settings->digest_start_date->toDateString()) }}" required>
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
				<hr>
				<small class="text-muted">
					Solo aparecen roles y usuarios con el permiso <code>manage_renewals</code>.
					Reciben el resumen actualmente: <b>{{ $recipients->isEmpty() ? 'nadie' : $recipients->map->getFullname()->join(', ') }}</b>.
				</small>
			</div>
		</div>
		<button type="submit" class="btn btn-success mb-4"><i class="fa fa-save mr-2"></i>Guardar configuración</button>
	</form>
@endsection
@section('scripts')
@parent
<script>
$(function() {
	function toggleDays() { $('#every-days').toggle($('#digest_frequency').val() === 'custom'); }
	$('#digest_frequency').on('change', toggleDays);
	toggleDays();
});
</script>
@endsection
