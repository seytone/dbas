<?php

namespace App\Notifications;

use App\Models\RenewalDigest;
use Illuminate\Notifications\Notification;

class RenewalDigestReady extends Notification
{
	protected $digest;

	public function __construct(RenewalDigest $digest)
	{
		$this->digest = $digest;
	}

	public function via($notifiable)
	{
		return ['database'];
	}

	public function toArray($notifiable)
	{
		return [
			'digest_id' => $this->digest->id,
			'items_count' => $this->digest->items_count,
			'digest_date' => $this->digest->digest_date->toDateString(),
		];
	}
}
