<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

use App\Models\Client;
use App\Models\Renewal;
use App\Models\RenewalDigest;
use App\Models\RenewalSetting;
use App\Notifications\RenewalDigestReady;
use App\Services\RenewalDigestService;
use App\User;
use Spatie\Permission\Models\Role;

class RenewalDigestsController extends Controller
{
	/**
	 * "Avanzado" screen: client picker for the history, generated digests
	 * with the read mark of the current user and, for administrators, the
	 * settings modal.
	 */
	public function index(RenewalDigestService $service)
	{
		$clients = Client::withTrashed()->whereIn('id', Renewal::select('client_id'))->orderBy('title')->get();
		$digests = RenewalDigest::orderByDesc('digest_date')->paginate(30);
		$mine = $this->notifications()->get()->keyBy(function ($n) { return $n->data['digest_id']; });

		$settings = Gate::allows('manage_renewals_config') ? $this->settingsForm($service) : [];

		return view('admin.renewals.advanced', compact('clients', 'digests', 'mine') + $settings);
	}

	/**
	 * Detail of a digest. Opening it marks it as read.
	 */
	public function show(RenewalDigest $digest)
	{
		$this->notifications()->whereNull('read_at')->get()
			->filter(function ($n) use ($digest) { return $n->data['digest_id'] === $digest->id; })
			->each->markAsRead();

		// Estado actual de cada renovación, junto a la foto del resumen.
		$current = Renewal::whereIn('id', collect($digest->items)->pluck('id'))->get()->keyBy('id');

		return view('admin.renewals.digest', compact('digest', 'current'));
	}

	public function readAll()
	{
		$this->notifications()->whereNull('read_at')->update(['read_at' => now()]);

		return back()->with('message', 'Notificaciones marcadas como leídas.');
	}

	/**
	 * Data of the settings modal, only for administrators.
	 */
	protected function settingsForm(RenewalDigestService $service): array
	{
		$settings = RenewalSetting::current();
		// Solo se ofrecen destinatarios que puedan abrir el módulo.
		$users = User::permission('manage_renewals')->where('active', true)->orderBy('name')->get();
		$roles = Role::with('permissions')->orderBy('name')->get()->filter(function ($role) {
			return $role->hasPermissionTo('manage_renewals');
		});
		$recipients = $service->recipients($settings);

		return compact('settings', 'users', 'roles', 'recipients');
	}

	protected function notifications()
	{
		return Auth::user()->notifications()->where('type', RenewalDigestReady::class);
	}
}
