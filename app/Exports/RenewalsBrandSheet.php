<?php

namespace App\Exports;

use App\Models\Renewal;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * One brand, laid out like the sheets of the old spreadsheet: title, month
 * sections by dispatch date (most recent first) and the same columns, plus
 * the status that the colors used to carry.
 */
class RenewalsBrandSheet implements WithTitle, WithEvents
{
	const COLUMNS = [
		'A' => ['Cliente y datos', 34],
		'B' => ['Nº factura o Nota de entrega', 18],
		'C' => ['Producto', 38],
		'D' => ['Cant.', 7],
		'E' => ['Vigencia', 9],
		'F' => ['Fecha despacho', 13],
		'G' => ['Fecha de renovación', 13],
		'H' => ['Estado', 14],
		'I' => ['Trello', 30],
		'J' => ['Comentarios', 40],
		'K' => ['Última gestión', 40],
	];

	const MONTHS = ['ENERO', 'FEBRERO', 'MARZO', 'ABRIL', 'MAYO', 'JUNIO', 'JULIO', 'AGOSTO', 'SEPTIEMBRE', 'OCTUBRE', 'NOVIEMBRE', 'DICIEMBRE'];

	// Los colores con los que se marcaba el estado en el Excel.
	const STATUS_FILL = [
		Renewal::IN_PROGRESS => 'FFF59D',
		Renewal::RENEWED => 'F8BBD0',
		Renewal::DECLINED => 'EF9A9A',
	];

	protected $brand;
	protected $title;
	protected $renewals;

	public function __construct(string $brand, string $title, Collection $renewals)
	{
		$this->brand = $brand;
		$this->title = $title;
		$this->renewals = $renewals;
	}

	public function title(): string
	{
		return $this->title;
	}

	public function registerEvents(): array
	{
		return [
			AfterSheet::class => function (AfterSheet $event) {
				$this->write($event->sheet->getDelegate());
			},
		];
	}

	protected function write(Worksheet $sheet): void
	{
		$last = array_key_last(self::COLUMNS);

		foreach (self::COLUMNS as $column => [$label, $width]) {
			$sheet->getColumnDimension($column)->setWidth($width);
			$sheet->setCellValue($column . '3', $label);
		}

		$sheet->mergeCells("A1:{$last}1");
		$sheet->setCellValue('A1', 'Control de renovación de licencias ' . mb_strtoupper($this->brand));
		$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
		$sheet->mergeCells("A2:{$last}2");
		$sheet->setCellValue('A2', sprintf('Exportado el %s · %d %s',
			Renewal::today()->format('d/m/Y'), $this->renewals->count(), $this->renewals->count() === 1 ? 'registro' : 'registros'));
		$sheet->getStyle('A2')->getFont()->setItalic(true)->getColor()->setRGB('6C757D');
		$sheet->getStyle("A1:{$last}2")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
		$sheet->getStyle("A3:{$last}3")->applyFromArray([
			'font' => ['bold' => true],
			'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E9ECEF']],
		]);

		$row = 4;
		$sections = $this->renewals
			->sortBy([
				function ($a, $b) { return $b->dispatched_at <=> $a->dispatched_at; },
				function ($a, $b) { return strcasecmp($a->client_title, $b->client_title); },
			])
			->groupBy(function ($r) { return $r->dispatched_at->format('Y-m'); });

		foreach ($sections as $renewals) {
			$month = $renewals->first()->dispatched_at;
			$sheet->mergeCells("A{$row}:{$last}{$row}");
			$sheet->setCellValue("A{$row}", self::MONTHS[$month->month - 1] . ' ' . $month->year);
			$sheet->getStyle("A{$row}")->applyFromArray([
				'font' => ['bold' => true],
				'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
				'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFF2CC']],
			]);
			$row++;

			foreach ($renewals as $renewal)
				$this->writeRenewal($sheet, $row++, $renewal);
		}

		$sheet->getStyle("A3:{$last}" . ($row - 1))->applyFromArray([
			'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'ADB5BD']]],
		]);
		$sheet->getStyle("A3:{$last}" . ($row - 1))->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
		$sheet->getStyle("B3:H" . ($row - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
		$sheet->freezePane('A4');
		$sheet->setSelectedCell('A4');
	}

	protected function writeRenewal(Worksheet $sheet, int $row, Renewal $renewal): void
	{
		$client = $renewal->client;
		$data = collect([$renewal->client_name, $renewal->client_document, $client->phone ?? null, $client->email ?? null, $client->address ?? null])
			->map(function ($value) { return trim((string) $value); })
			->filter()
			->unique()
			->implode("\n");

		// Todo el texto va como texto: un comentario que empiece con "=" no
		// debe convertirse en fórmula.
		$this->text($sheet, "A{$row}", $data);
		$this->text($sheet, "B{$row}", $renewal->document_label);
		$this->text($sheet, "C{$row}", $renewal->product_title);
		$sheet->setCellValue("D{$row}", $renewal->quantity);
		$this->text($sheet, "E{$row}", $renewal->term_years . ($renewal->term_years === 1 ? ' año' : ' años'));
		$sheet->setCellValue("F{$row}", ExcelDate::PHPToExcel($renewal->dispatched_at));
		$sheet->setCellValue("G{$row}", ExcelDate::PHPToExcel($renewal->renews_at));
		$sheet->getStyle("F{$row}:G{$row}")->getNumberFormat()->setFormatCode('dd/mm/yyyy');
		$this->text($sheet, "H{$row}", $renewal->status_label);
		if (isset(self::STATUS_FILL[$renewal->status]))
			$sheet->getStyle("H{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::STATUS_FILL[$renewal->status]);

		if ($renewal->trello) {
			$this->text($sheet, "I{$row}", $renewal->trello);
			$sheet->getCell("I{$row}")->getHyperlink()->setUrl($renewal->trello);
			$sheet->getStyle("I{$row}")->getFont()->setUnderline(true)->getColor()->setRGB('0563C1');
		}

		$this->text($sheet, "J{$row}", $renewal->notes);
		$this->text($sheet, "K{$row}", $this->lastContact($renewal));
	}

	protected function text(Worksheet $sheet, string $cell, ?string $value): void
	{
		if ($value !== null && $value !== '')
			$sheet->setCellValueExplicit($cell, $value, DataType::TYPE_STRING);
	}

	/**
	 * Last contact registered by a person; the system entries are left out.
	 */
	protected function lastContact(Renewal $renewal): ?string
	{
		$event = $renewal->events->first(function ($event) {
			return array_key_exists($event->action, config('renewals.actions'));
		});

		if (! $event)
			return null;

		return $event->happened_at->format('d/m/Y') . ' · ' . $event->action_label
			. ($event->description ? ': ' . $event->description : '');
	}
}
