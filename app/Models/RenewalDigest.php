<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RenewalDigest extends Model
{
	protected $fillable = ['digest_date', 'window_days', 'items', 'items_count'];

	protected $casts = [
		'digest_date' => 'date',
		'items' => 'array',
	];
}
