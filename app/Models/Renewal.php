<?php

namespace App\Models;

use App\Support\DisplayName;
use App\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Renewal extends Model
{
	use SoftDeletes;

	const PENDING = 'pending';
	const IN_PROGRESS = 'in_progress';
	const RENEWED = 'renewed';
	const DECLINED = 'declined';

	protected $fillable = [
		'client_id',
		'client_title',
		'client_document',
		'brand_id',
		'product_id',
		'product_title',
		'quantity',
		'term_years',
		'dispatched_at',
		'renews_at',
		'status',
		'sale_id',
		'administrative_document_id',
		'external_document',
		'trello',
		'notes',
		'previous_renewal_id',
		'created_by'
	];

	protected $casts = [
		'dispatched_at' => 'date',
		'renews_at' => 'date',
	];

	protected $attributes = [
		'status' => self::PENDING,
	];

	protected static function booted()
	{
		// Al eliminar un período se libera el enlace con el anterior: si no,
		// el unique impediría volver a generarlo.
		static::deleting(function (Renewal $renewal) {
			if ($renewal->previous_renewal_id) {
				$renewal->previous_renewal_id = null;
				$renewal->saveQuietly();
			}
		});
	}

	public function client()
	{
		return $this->belongsTo(Client::class)->withTrashed();
	}

	public function brand()
	{
		return $this->belongsTo(Brand::class)->withTrashed();
	}

	public function sale()
	{
		return $this->belongsTo(Sale::class);
	}

	public function document()
	{
		return $this->belongsTo(AdministrativeDocument::class, 'administrative_document_id');
	}

	public function events()
	{
		return $this->hasMany(RenewalEvent::class)->orderByDesc('happened_at')->orderByDesc('id');
	}

	public function previous()
	{
		return $this->belongsTo(self::class, 'previous_renewal_id');
	}

	public function next()
	{
		return $this->hasOne(self::class, 'previous_renewal_id');
	}

	public function author()
	{
		return $this->belongsTo(User::class, 'created_by')->withTrashed();
	}

	/**
	 * Today in Venezuela, at midnight, comparable with the date casts.
	 */
	public static function today(): Carbon
	{
		return Carbon::parse(Carbon::now(config('renewals.timezone'))->toDateString());
	}

	/**
	 * Renewals still to be worked: not closed yet.
	 */
	public function scopeOpen($query)
	{
		return $query->whereIn('status', [self::PENDING, self::IN_PROGRESS]);
	}

	/**
	 * Open renewals due within the given days. Overdue ones stay in the list
	 * until someone closes them.
	 */
	public function scopeDueWithin($query, int $days)
	{
		return $query->open()
			->whereDate('renews_at', '<=', static::today()->addDays($days)->toDateString())
			->orderBy('renews_at')
			->orderBy('client_title');
	}

	public function isOpen(): bool
	{
		return in_array($this->status, [self::PENDING, self::IN_PROGRESS]);
	}

	/**
	 * Days left until the renewal date; negative when overdue.
	 */
	public function getDaysLeftAttribute(): int
	{
		return static::today()->diffInDays($this->renews_at, false);
	}

	/**
	 * Client name normalized for display (see DisplayName).
	 */
	public function getClientNameAttribute(): string
	{
		return DisplayName::format($this->client_title);
	}

	public function getStatusLabelAttribute(): string
	{
		return config("renewals.statuses.{$this->status}.label", $this->status);
	}

	public function getStatusBadgeAttribute(): string
	{
		return config("renewals.statuses.{$this->status}.badge", 'secondary');
	}

	/**
	 * Sale document as shown to the user, whatever its origin.
	 */
	public function getDocumentLabelAttribute(): ?string
	{
		if ($this->sale)
			return ($this->sale->invoice_type === 'factura' ? 'Factura ' : 'Nota ') . $this->sale->invoice_number;

		if ($this->document)
			return 'Nota de Entrega ' . $this->document->formatted_number;

		return $this->external_document;
	}
}
