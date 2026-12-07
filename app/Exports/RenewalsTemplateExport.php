<?php

namespace App\Exports;

use App\Services\RenewalImportService;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;

class RenewalsTemplateExport implements FromArray, ShouldAutoSize, WithTitle
{
	public function array(): array
	{
		return [array_keys(RenewalImportService::COLUMNS)];
	}

	public function title(): string
	{
		return 'Renovaciones';
	}
}
