<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Renewals as the spreadsheet they replace: one sheet per brand, the most
 * used brands first.
 */
class RenewalsExport implements WithMultipleSheets
{
	protected $renewals;

	public function __construct(Collection $renewals)
	{
		$this->renewals = $renewals;
	}

	public function sheets(): array
	{
		$used = [];

		return $this->renewals
			->groupBy('brand_id')
			->sortBy([
				function ($a, $b) { return $b->count() <=> $a->count(); },
				function ($a, $b) { return strcasecmp($a->first()->brand->title, $b->first()->brand->title); },
			])
			->map(function ($renewals) use (&$used) {
				$brand = $renewals->first()->brand->title;

				return new RenewalsBrandSheet($brand, $this->sheetTitle($brand, $used), $renewals);
			})
			->values()
			->all();
	}

	/**
	 * Excel only accepts 31 characters, no []:*?/\ and no repeated names.
	 */
	protected function sheetTitle(string $brand, array &$used): string
	{
		$base = trim(mb_substr(preg_replace('/[\[\]:*?\/\\\\]/', ' ', $brand), 0, 28)) ?: 'Marca';
		$title = $base;
		for ($i = 2; in_array(mb_strtolower($title), $used); $i++)
			$title = $base . ' ' . $i;

		$used[] = mb_strtolower($title);

		return $title;
	}
}
