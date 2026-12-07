<?php

namespace App\Services;

use App\Models\Renewal;
use App\Models\RenewalDigest;
use App\Models\RenewalSetting;
use App\Notifications\RenewalDigestReady;
use App\User;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RenewalDigestService
{
	/**
	 * Generate the digest of the current period if it hasn't been generated.
	 * Safe to call any number of times.
	 */
	public function generateIfDue(): ?RenewalDigest
	{
		$settings = RenewalSetting::current();
		$date = $this->dueDate($settings);

		if (! $date || RenewalDigest::whereDate('digest_date', $date->toDateString())->exists())
			return null;

		$recipients = $this->recipients($settings);
		if ($recipients->isEmpty())
			return null;

		// Con una frecuencia mayor que la ventana quedarían renovaciones
		// sin avisar entre un resumen y el siguiente.
		$window = max($settings->window_days, $settings->digestDays());
		$renewals = Renewal::with('brand')->dueWithin($window)->get();
		if ($renewals->isEmpty())
			return null;

		try {
			return DB::transaction(function () use ($date, $window, $renewals, $recipients) {
				$digest = RenewalDigest::create([
					'digest_date' => $date,
					'window_days' => $window,
					'items_count' => $renewals->count(),
					'items' => $renewals->map(function ($r) {
						return [
							'id' => $r->id,
							'client' => $r->client_title,
							'brand' => $r->brand->title,
							'product' => $r->product_title,
							'quantity' => $r->quantity,
							'renews_at' => $r->renews_at->toDateString(),
							'status' => $r->status,
						];
					})->values()->all(),
				]);

				$recipients->each->notify(new RenewalDigestReady($digest));

				return $digest;
			});
		} catch (QueryException $e) {
			// 1062: otra petición simultánea acaba de generar este período.
			if (($e->errorInfo[1] ?? null) === 1062)
				return null;
			throw $e;
		}
	}

	/**
	 * Date of the current period: the last one that is not in the future.
	 */
	protected function dueDate(RenewalSetting $settings): ?Carbon
	{
		$today = Renewal::today();

		if (! $settings->digest_enabled || $settings->digest_start_date->gt($today))
			return null;

		$every = $settings->digestDays();
		$elapsed = intdiv($settings->digest_start_date->diffInDays($today), $every);

		return Carbon::parse($settings->digest_start_date->toDateString())->addDays($elapsed * $every);
	}

	/**
	 * Users picked one by one or through their role, as long as they can
	 * actually open the module.
	 */
	public function recipients(RenewalSetting $settings): Collection
	{
		return User::where('active', true)
			->where(function ($q) use ($settings) {
				$q->whereIn('id', $settings->digest_users ?: [])
					->orWhereHas('roles', function ($r) use ($settings) {
						$r->whereIn('roles.id', $settings->digest_roles ?: []);
					});
			})
			->get()
			->filter(function ($user) {
				return $user->can('manage_renewals');
			})
			->values();
	}
}
