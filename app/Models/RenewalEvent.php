<?php

namespace App\Models;

use App\User;
use Illuminate\Database\Eloquent\Model;

class RenewalEvent extends Model
{
	protected $fillable = ['renewal_id', 'user_id', 'action', 'happened_at', 'description'];

	protected $casts = ['happened_at' => 'date'];

	public function renewal()
	{
		return $this->belongsTo(Renewal::class);
	}

	public function user()
	{
		return $this->belongsTo(User::class)->withTrashed();
	}

	public function getActionLabelAttribute(): string
	{
		return config("renewals.actions.{$this->action}")
			?? config("renewals.system_actions.{$this->action}", $this->action);
	}
}
