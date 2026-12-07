<?php

namespace App\Services;

use App\Models\Renewal;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RenewalService
{
	public function create(array $data, string $action = 'created', ?string $description = null): Renewal
	{
		return DB::transaction(function () use ($data, $action, $description) {
			$renewal = Renewal::create($data + ['created_by' => Auth::id()]);
			$this->log($renewal, $action, $description);
			return $renewal;
		});
	}

	public function log(Renewal $renewal, string $action, ?string $description = null, $date = null): void
	{
		$renewal->events()->create([
			'user_id' => Auth::id(),
			'action' => $action,
			'happened_at' => $date ?: Renewal::today(),
			'description' => $description,
		]);
	}

	/**
	 * Move the renewal to a new status, keeping the log and the next period
	 * in sync. Returns a warning for the user, if any.
	 */
	public function changeStatus(Renewal $renewal, string $status): ?string
	{
		return DB::transaction(function () use ($renewal, $status) {
			// Bloqueo: dos usuarios marcando "Renovado" a la vez no deben
			// generar dos períodos.
			$locked = Renewal::lockForUpdate()->findOrFail($renewal->id);
			$from = $locked->status;

			if ($from === $status)
				return null;

			$fromLabel = $locked->status_label;
			$locked->update(['status' => $status]);
			$this->log($locked, 'status', $fromLabel . ' → ' . $locked->status_label);

			if ($status === Renewal::RENEWED) {
				$this->createNext($locked);
				return null;
			}

			return $from === Renewal::RENEWED ? $this->undoNext($locked) : null;
		});
	}

	/**
	 * Create the following period, linked to this one. The new date counts
	 * from the renewal date, not from the day it was marked.
	 */
	public function createNext(Renewal $renewal): Renewal
	{
		$existing = $renewal->next()->first();
		if ($existing)
			return $existing;

		return $this->create([
			'client_id' => $renewal->client_id,
			'client_title' => $renewal->client->title,
			'client_document' => $renewal->client->document,
			'brand_id' => $renewal->brand_id,
			'product_id' => $renewal->product_id,
			'product_title' => $renewal->product_title,
			'quantity' => $renewal->quantity,
			'term_years' => $renewal->term_years,
			'dispatched_at' => $renewal->renews_at,
			'renews_at' => $renewal->renews_at->copy()->addYearsNoOverflow($renewal->term_years),
			'previous_renewal_id' => $renewal->id,
		], 'created', 'Generado automáticamente a partir de la renovación del ' . $renewal->renews_at->format('d/m/Y'));
	}

	/**
	 * "Renovado" was reverted: drop the generated period, unless somebody
	 * already worked on it.
	 */
	protected function undoNext(Renewal $renewal): ?string
	{
		$next = $renewal->next()->first();
		if (! $next)
			return null;

		if ($next->status !== Renewal::PENDING || $next->events()->count() > 1)
			return 'El período siguiente (' . $next->renews_at->format('d/m/Y') . ') ya tiene gestión registrada y no se eliminó. Revísalo si no corresponde.';

		$next->delete();

		return null;
	}
}
