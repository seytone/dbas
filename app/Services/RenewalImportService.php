<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\Renewal;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * Carga del histórico de renovaciones desde el Excel normalizado.
 * analyze() no escribe nada; import() vuelve a analizar y guarda.
 */
class RenewalImportService
{
	/** Encabezados de la plantilla => clave interna. */
	const COLUMNS = [
		'Cliente' => 'client',
		'RIF' => 'document',
		'Correo' => 'email',
		'Teléfono' => 'phone',
		'Dirección' => 'address',
		'Marca' => 'brand',
		'Producto' => 'product',
		'Cantidad' => 'quantity',
		'Documento de venta' => 'sale_document',
		'Fecha de despacho' => 'dispatched_at',
		'Fecha de renovación' => 'renews_at',
		'Vigencia (años)' => 'term_years',
		'Estado' => 'status',
		'Trello' => 'trello',
		'Observaciones' => 'notes',
	];

	const STATUSES = [
		'' => Renewal::PENDING,
		'sin-contactar' => Renewal::PENDING,
		'en-gestion' => Renewal::IN_PROGRESS,
		'renovado' => Renewal::RENEWED,
		'renovo' => Renewal::RENEWED,
		'no-renovo' => Renewal::DECLINED,
		'no-renovado' => Renewal::DECLINED,
	];

	protected $service;

	public function __construct(RenewalService $service)
	{
		$this->service = $service;
	}

	/**
	 * Each row: sheet, line, data, result (ok|duplicate|error), messages.
	 */
	public function analyze(string $path): Collection
	{
		$matcher = new ClientMatcher;
		$brands = $this->brands();
		$existing = Renewal::with('client')->get()->mapWithKeys(function ($r) {
			return [$this->key($r->client->document, $r->brand_id, $r->product_title, $r->renews_at) => true];
		})->all();

		return $this->read($path)->map(function ($row) use ($matcher, $brands, &$existing) {
			if (isset($row['error']))
				return $row + ['result' => 'error', 'messages' => [$row['error']]];

			[$data, $errors, $warnings] = $this->parse($row['data']);
			if ($errors)
				return $row + ['result' => 'error', 'messages' => $errors];

			$match = $matcher->find($data['document']);
			if ($match['warning'])
				$warnings[] = $match['warning'];
			elseif (! $match['client'])
				$warnings[] = 'Cliente nuevo: se creará';
			elseif (Str::slug($match['client']->title) !== Str::slug($data['client']))
				$warnings[] = 'El RIF ya está registrado como "' . $match['client']->title . '"; se usará ese cliente';

			$brand = $brands->get(Str::slug($data['brand']));
			if (! $brand)
				$warnings[] = 'La marca "' . $data['brand'] . '" no existe y se creará';

			$key = $this->key(
				$match['client'] ? $match['client']->document : $data['document'],
				$brand ? $brand->id : Str::slug($data['brand']),
				$data['product'],
				$data['renews_at']
			);
			$duplicate = isset($existing[$key]);
			$existing[$key] = true;

			return array_merge($row, [
				'data' => $data,
				'result' => $duplicate ? 'duplicate' : 'ok',
				'messages' => $duplicate ? ['Ya está registrada o repetida en el archivo'] : $warnings,
				// Para el resumen de la vista previa.
				'client_key' => $match['client'] ? 'id:' . $match['client']->id : 'doc:' . ClientMatcher::normalize($data['document']),
				'new_client' => ! $match['client'],
				'new_brand' => ! $brand,
			]);
		});
	}

	/**
	 * Import every valid row in a single transaction.
	 */
	public function import(string $path): array
	{
		return DB::transaction(function () use ($path) {
			$rows = $this->analyze($path);
			$matcher = new ClientMatcher;
			$brands = $this->brands();
			$imported = collect();

			foreach ($rows->where('result', 'ok') as $row) {
				$d = $row['data'];
				$client = $matcher->findOrCreate(['title' => $d['client']] + $d);
				$slug = Str::slug($d['brand']);
				if (! $brands->has($slug))
					$brands->put($slug, Brand::create(['title' => $d['brand'], 'description' => $d['brand']]));

				$imported->push($this->service->create([
					'client_id' => $client->id,
					'client_title' => $client->title,
					'client_document' => $client->document,
					'brand_id' => $brands->get($slug)->id,
					'product_title' => $d['product'],
					'quantity' => $d['quantity'],
					'term_years' => $d['term_years'],
					'dispatched_at' => $d['dispatched_at'],
					'renews_at' => $d['renews_at'],
					'status' => $d['status'],
					'external_document' => $d['sale_document'],
					'trello' => $d['trello'],
					'notes' => $d['notes'],
				], 'import'));
			}

			return [
				'imported' => $imported->count(),
				'generated' => $this->chain($imported),
				'duplicates' => $rows->where('result', 'duplicate')->count(),
				'errors' => $rows->where('result', 'error')->count(),
			];
		});
	}

	/**
	 * Link each imported "Renovado" with its following period. When that
	 * period isn't registered, it is generated. Returns how many were.
	 */
	protected function chain(Collection $imported): int
	{
		$generated = 0;

		foreach ($imported->where('status', Renewal::RENEWED)->sortBy('renews_at') as $renewal) {
			$expected = $renewal->renews_at->copy()->addYearsNoOverflow($renewal->term_years);

			// El nombre del producto suele variar de un año a otro, así que
			// basta con cliente, marca y cercanía a la fecha esperada; el
			// mismo producto tiene prioridad.
			$next = Renewal::where('client_id', $renewal->client_id)
				->where('brand_id', $renewal->brand_id)
				->where('id', '!=', $renewal->id)
				->whereNull('previous_renewal_id')
				->whereBetween('renews_at', [$expected->copy()->subDays(90)->toDateString(), $expected->copy()->addDays(90)->toDateString()])
				->get()
				->sortBy(function ($r) use ($renewal, $expected) {
					$other = Str::slug($r->product_title) === Str::slug($renewal->product_title) ? 0 : 1000;
					return $other + $r->renews_at->diffInDays($expected);
				})
				->first();

			if ($next) {
				$next->update(['previous_renewal_id' => $renewal->id]);
			} else {
				$this->service->createNext($renewal);
				$generated++;
			}
		}

		return $generated;
	}

	/**
	 * Read every sheet. A sheet without a "Marca" column takes its own name
	 * as the brand, as in the client's control file.
	 */
	protected function read(string $path): Collection
	{
		$reader = IOFactory::createReaderForFile($path);
		$reader->setReadDataOnly(true);
		$book = $reader->load($path);

		$known = [];
		foreach (self::COLUMNS as $title => $key)
			$known[Str::slug($title)] = $key;

		$blank = array_fill_keys(array_values(self::COLUMNS), null);
		$rows = collect();

		foreach ($book->getAllSheets() as $sheet) {
			$cells = $sheet->toArray(null, true, false, false);
			$map = null;

			foreach ($cells as $i => $line) {
				if (! $map) {
					$found = [];
					foreach ($line as $col => $title)
						if ($key = $known[Str::slug((string) $title)] ?? null)
							$found[$col] = $key;

					if (in_array('client', $found) && in_array('product', $found))
						$map = $found;
					continue;
				}

				$data = $blank;
				foreach ($map as $col => $key) {
					$value = $line[$col] ?? null;
					$data[$key] = is_string($value) ? (trim($value) === '' ? null : trim($value)) : $value;
				}
				if (! array_filter($data, function ($v) { return $v !== null; }))
					continue;
				if (! in_array('brand', $map))
					$data['brand'] = trim($sheet->getTitle());

				$rows->push(['sheet' => $sheet->getTitle(), 'line' => $i + 1, 'data' => $data]);
			}

			if (! $map && collect($cells)->flatten()->filter()->isNotEmpty())
				$rows->push(['sheet' => $sheet->getTitle(), 'line' => 1, 'data' => $blank, 'error' => 'La hoja no tiene los encabezados de la plantilla']);
		}

		return $rows;
	}

	/**
	 * Returns [data, errors, warnings].
	 */
	protected function parse(array $d): array
	{
		$errors = [];
		$warnings = [];

		foreach (['client' => 'cliente', 'document' => 'RIF', 'brand' => 'marca', 'product' => 'producto'] as $key => $label) {
			$d[$key] = preg_replace('/\s+/u', ' ', (string) $d[$key]);
			if ($d[$key] === '')
				$errors[] = 'Falta: ' . $label;
			elseif (mb_strlen($d[$key]) > 190)
				$errors[] = 'Texto demasiado largo: ' . $label;
		}

		if ($d['document'] !== '' && ! preg_match('/\d{5,}/', ClientMatcher::normalize($d['document'])))
			$errors[] = 'RIF o cédula no válido: "' . $d['document'] . '"';

		foreach (['email' => 'correo', 'phone' => 'teléfono', 'sale_document' => 'documento de venta'] as $key => $label) {
			$d[$key] = $d[$key] === null ? null : preg_replace('/\s+/u', ' ', (string) $d[$key]);
			if (mb_strlen((string) $d[$key]) > 100)
				$errors[] = 'Texto demasiado largo: ' . $label;
		}

		if ($d['quantity'] === null)
			$d['quantity'] = 1;
		elseif (! is_numeric($d['quantity']) || $d['quantity'] < 1 || $d['quantity'] > 100000 || (int) $d['quantity'] != $d['quantity'])
			$errors[] = 'Cantidad no válida: "' . $d['quantity'] . '"';
		$d['quantity'] = (int) $d['quantity'];

		$dates = [];
		foreach (['dispatched_at' => 'despacho', 'renews_at' => 'renovación'] as $key => $label) {
			$dates[$key] = $this->date($d[$key]);
			if ($d[$key] !== null && ! $dates[$key])
				$errors[] = 'Fecha de ' . $label . ' no válida: "' . $d[$key] . '"';
		}

		$term = 1;
		if ($d['term_years'] !== null) {
			if (preg_match('/^\s*(\d+)/', (string) $d['term_years'], $m) && $m[1] >= 1 && $m[1] <= 10)
				$term = (int) $m[1];
			else
				$errors[] = 'Vigencia no válida: "' . $d['term_years'] . '"';
		} elseif ($dates['dispatched_at'] && $dates['renews_at']) {
			$term = min(10, max(1, (int) round($dates['dispatched_at']->diffInDays($dates['renews_at']) / 365)));
		}

		if (! $errors) {
			if (! $dates['dispatched_at'] && ! $dates['renews_at']) {
				$errors[] = 'Falta: fecha de renovación';
			} elseif (! $dates['renews_at']) {
				$dates['renews_at'] = $dates['dispatched_at']->copy()->addYearsNoOverflow($term);
				$warnings[] = 'Fecha de renovación calculada';
			} elseif (! $dates['dispatched_at']) {
				$dates['dispatched_at'] = $dates['renews_at']->copy()->subYearsNoOverflow($term);
				$warnings[] = 'Fecha de despacho calculada';
			} elseif ($dates['renews_at']->lte($dates['dispatched_at'])) {
				$errors[] = 'La renovación no es posterior al despacho';
			}
		}

		$status = self::STATUSES[Str::slug((string) $d['status'])] ?? null;
		if (! $status)
			$errors[] = 'Estado no reconocido: "' . $d['status'] . '"';
		elseif ($d['status'] === null)
			$warnings[] = 'Sin estado: quedará "Sin contactar"';

		if ($d['trello'] !== null && ! preg_match('/^https?:\/\//i', (string) $d['trello'])) {
			$warnings[] = 'El enlace de Trello no es válido y pasó a observaciones';
			$d['notes'] = trim($d['notes'] . "\nTrello: " . $d['trello']);
			$d['trello'] = null;
		}

		return [array_merge($d, $dates, ['term_years' => $term, 'status' => $status]), $errors, $warnings];
	}

	protected function date($value): ?Carbon
	{
		$date = null;

		if (is_int($value) || is_float($value)) {
			if ($value > 0 && $value < 100000)
				$date = Carbon::parse(ExcelDate::excelToDateTimeObject($value)->format('Y-m-d'));
		} elseif (preg_match('/^(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{4})$/', (string) $value, $m)) {
			if (checkdate($m[2], $m[1], $m[3]))
				$date = Carbon::parse("$m[3]-$m[2]-$m[1]");
		} elseif (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})/', (string) $value, $m)) {
			if (checkdate($m[2], $m[3], $m[1]))
				$date = Carbon::parse("$m[1]-$m[2]-$m[3]");
		}

		return $date && $date->year >= 2000 && $date->year <= 2100 ? $date : null;
	}

	protected function brands(): Collection
	{
		return Brand::orderByDesc('id')->get()->toBase()->keyBy(function ($b) { return Str::slug($b->title); });
	}

	protected function key($document, $brand, $product, $renewsAt): string
	{
		return implode('|', [ClientMatcher::normalize($document), $brand, Str::slug($product), $renewsAt->toDateString()]);
	}
}
