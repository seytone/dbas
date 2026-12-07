<?php

namespace App\Http\View;

use App\Models\Renewal;
use App\Models\RenewalSetting;
use App\Notifications\RenewalDigestReady;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RenewalsComposer
{
	/**
	 * Counters for the menu and the bell. They show up on every page, so a
	 * failure here must never take the page down.
	 */
	public function compose(View $view)
	{
		$counters = request()->attributes->get('renewals_counters');

		if ($counters === null) {
			$counters = ['renewalsPendingCount' => 0, 'renewalsUnread' => 0];
			try {
				if (Auth::check() && Auth::user()->can('manage_renewals'))
					$counters = [
						'renewalsPendingCount' => Renewal::dueWithin(RenewalSetting::current()->window_days)->count(),
						'renewalsUnread' => $this->unread()->count(),
					];
			} catch (\Throwable $e) {
				report($e);
			}
			request()->attributes->set('renewals_counters', $counters);
		}

		$view->with($counters);
	}

	/**
	 * Upcoming renewals panel of the dashboard.
	 */
	public function panel(View $view)
	{
		$window = RenewalSetting::current()->window_days;

		$view->with([
			'panelWindow' => $window,
			'panelTotal' => Renewal::dueWithin($window)->count(),
			'panelRenewals' => Renewal::with(['brand', 'client'])->dueWithin($window)->limit(10)->get(),
			'panelUnread' => $this->unread()->limit(3)->get(),
		]);
	}

	protected function unread()
	{
		return Auth::user()->unreadNotifications()->where('type', RenewalDigestReady::class);
	}
}
