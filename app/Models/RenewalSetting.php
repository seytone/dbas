<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RenewalSetting extends Model
{
	protected $fillable = [
		'window_days',
		'digest_enabled',
		'digest_frequency',
		'digest_every_days',
		'digest_start_date',
		'digest_users',
		'digest_roles'
	];

	protected $casts = [
		'digest_enabled' => 'boolean',
		'digest_start_date' => 'date',
		'digest_users' => 'array',
		'digest_roles' => 'array',
	];

	/**
	 * The module keeps a single settings row.
	 */
	public static function current(): self
	{
		return static::first() ?? static::create([
			'window_days' => 30,
			'digest_enabled' => false,
			'digest_frequency' => 'weekly',
			'digest_start_date' => Renewal::today(),
			'digest_users' => [],
			'digest_roles' => [],
		]);
	}

	/**
	 * Days between one digest and the next.
	 */
	public function digestDays(): int
	{
		$days = config("renewals.frequencies.{$this->digest_frequency}.days") ?? $this->digest_every_days;

		return max(1, (int) $days);
	}
}
