<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

use App\Models\RenewalSetting;
use App\Services\RenewalDigestService;
use App\User;
use Spatie\Permission\Models\Role;

class RenewalSettingsController extends Controller
{
	public function edit(RenewalDigestService $digests)
	{
		$settings = RenewalSetting::current();
		// Solo se ofrecen destinatarios que puedan abrir el módulo.
		$users = User::permission('manage_renewals')->where('active', true)->orderBy('name')->get();
		$roles = Role::with('permissions')->orderBy('name')->get()->filter(function ($role) {
			return $role->hasPermissionTo('manage_renewals');
		});
		$recipients = $digests->recipients($settings);

		return view('admin.renewals.settings', compact('settings', 'users', 'roles', 'recipients'));
	}

	public function update(Request $request)
	{
		$data = $request->validate([
			'window_days' => 'required|integer|min:1|max:365',
			'digest_frequency' => ['required', Rule::in(array_keys(config('renewals.frequencies')))],
			'digest_every_days' => 'nullable|required_if:digest_frequency,custom|integer|min:1|max:365',
			'digest_start_date' => 'required|date_format:Y-m-d',
			'digest_users' => 'nullable|array',
			'digest_users.*' => 'integer|exists:users,id',
			'digest_roles' => 'nullable|array',
			'digest_roles.*' => 'integer|exists:roles,id',
		], [], [
			'window_days' => 'ventana de anticipación',
			'digest_frequency' => 'frecuencia',
			'digest_every_days' => 'cantidad de días',
			'digest_start_date' => 'fecha de inicio',
		]);

		$data['digest_enabled'] = $request->boolean('digest_enabled');
		$data['digest_users'] = array_map('intval', $data['digest_users'] ?? []);
		$data['digest_roles'] = array_map('intval', $data['digest_roles'] ?? []);

		RenewalSetting::current()->update($data);

		return redirect()->route('admin.renewals.settings.edit')->with('message', 'Configuración de renovaciones actualizada.');
	}
}
