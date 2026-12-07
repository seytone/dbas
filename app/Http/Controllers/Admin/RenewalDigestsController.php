<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;

use App\Models\Renewal;
use App\Models\RenewalDigest;
use App\Notifications\RenewalDigestReady;

class RenewalDigestsController extends Controller
{
	/**
	 * History of generated digests, with the read mark of the current user.
	 */
	public function index()
	{
		$digests = RenewalDigest::orderByDesc('digest_date')->paginate(30);
		$mine = $this->notifications()->get()->keyBy(function ($n) { return $n->data['digest_id']; });

		return view('admin.renewals.digests', compact('digests', 'mine'));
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

	protected function notifications()
	{
		return Auth::user()->notifications()->where('type', RenewalDigestReady::class);
	}
}
