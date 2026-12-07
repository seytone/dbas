<?php

namespace App\Console\Commands;

use App\Services\RenewalDigestService;
use Illuminate\Console\Command;

class GenerateRenewalDigest extends Command
{
	protected $signature = 'renewals:digest';

	protected $description = 'Genera el resumen interno de renovaciones si corresponde';

	public function handle(RenewalDigestService $service)
	{
		$digest = $service->generateIfDue();

		$this->info($digest ? "Resumen generado: {$digest->items_count} renovaciones." : 'No hay resumen pendiente por generar.');

		return 0;
	}
}
