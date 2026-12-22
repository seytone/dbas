<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

use App\Models\RenewalSetting;

class RenewalSettingsController extends Controller
{
	/**
	 * The form lives in a modal of the digests screen (see
	 * RenewalDigestsController). Its errors go to their own bag so the modal
	 * can open again by itself.
	 */
	public function update(Request $request)
	{
		$data = $request->validateWithBag('settings', [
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

		return redirect()->route('admin.renewals.advanced')->with('message', 'Configuración de renovaciones actualizada.');
	}
}
