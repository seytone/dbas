<?php

namespace App\Http\Controllers\Admin;

use App\Exports\RenewalsExport;
use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

use App\Models\AdministrativeDocument;
use App\Models\Brand;
use App\Models\Client;
use App\Models\Product;
use App\Models\Renewal;
use App\Models\RenewalSetting;
use App\Models\Sale;
use App\Services\ClientMatcher;
use App\Services\RenewalService;

use Carbon\Carbon;
use Maatwebsite\Excel\Facades\Excel;

class RenewalsController extends Controller
{
	protected $service;

	public function __construct(RenewalService $service)
	{
		$this->service = $service;
	}

	/**
	 * Listing. Opens on the pending ones (the old "Pendientes" screen); the
	 * "all" view shows everything. Filters travel in the query string so they
	 * survive after managing a renewal from the list.
	 */
	public function index(Request $request)
	{
		$filters = $this->filters($request);
		$window = RenewalSetting::current()->window_days;

		$renewals = $this->filtered($filters, $window)->with(['brand', 'client', 'sale', 'document'])->get();
		$brands = $this->brandOptions();
		$clients = Client::withTrashed()->whereIn('id', Renewal::select('client_id'))->orderBy('title')->get();
		$totals = ['pending' => Renewal::dueWithin($window)->count(), 'all' => Renewal::count()];

		return view('admin.renewals.index', compact('renewals', 'brands', 'clients', 'filters', 'window', 'totals'));
	}

	/**
	 * Excel with what the listing shows: one sheet per brand, like the
	 * spreadsheet it replaces.
	 */
	public function export(Request $request)
	{
		$filters = $this->filters($request);
		$renewals = $this->filtered($filters, RenewalSetting::current()->window_days)
			->with(['brand', 'client', 'sale', 'document', 'events'])->get();

		if ($renewals->isEmpty())
			return back()->with('warning', 'No hay renovaciones para exportar con los filtros actuales.');

		$name = 'renovaciones_' . ($filters['view'] === 'pending' ? 'pendientes_' : '') . Renewal::today()->format('Y-m-d') . '.xlsx';

		return Excel::download(new RenewalsExport($renewals), $name);
	}

	/**
	 * Full history of one client. The client is picked in "Avanzado".
	 */
	public function history(Request $request)
	{
		$clients = Client::withTrashed()->whereIn('id', Renewal::select('client_id'))->orderBy('title')->get();
		$client = $request->client_id ? $clients->firstWhere('id', (int) $request->client_id) : null;

		if (! $client)
			return redirect()->route('admin.renewals.advanced');

		$years = collect();
		if ($client)
			$years = Renewal::with(['brand', 'events.user', 'sale', 'document'])
				->where('client_id', $client->id)
				->orderByDesc('renews_at')
				->get()
				->groupBy(function ($r) { return $r->renews_at->year; });

		return view('admin.renewals.history', compact('clients', 'client', 'years'));
	}

	public function create()
	{
		return view('admin.renewals.form', $this->formData(new Renewal(['quantity' => 1, 'term_years' => 1])));
	}

	public function store(Request $request)
	{
		$data = $this->validated($request);

		$renewal = DB::transaction(function () use ($data) {
			return $this->service->create($this->withClient($data));
		});

		return redirect()->route('admin.renewals.show', $renewal)->with('message', 'Renovación registrada exitosamente.');
	}

	public function show(Renewal $renewal)
	{
		$renewal->load(['client', 'brand', 'sale', 'document', 'events.user', 'previous', 'next', 'author']);

		return view('admin.renewals.show', compact('renewal'));
	}

	public function edit(Renewal $renewal)
	{
		return view('admin.renewals.form', $this->formData($renewal));
	}

	public function update(Request $request, Renewal $renewal)
	{
		$data = $this->validated($request, $renewal);

		DB::transaction(function () use ($data, $renewal) {
			$data = $this->withClient($data);

			// El snapshot del cliente solo cambia si se cambió de cliente.
			if ((int) $data['client_id'] === (int) $renewal->client_id)
				unset($data['client_title'], $data['client_document']);

			$renewal->fill($data);
			if ($renewal->isDirty()) {
				$renewal->save();
				$this->service->log($renewal, 'updated');
			}
		});

		return redirect()->route('admin.renewals.show', $renewal)->with('message', 'Renovación actualizada exitosamente.');
	}

	/**
	 * Register a contact in the log and/or change the status.
	 */
	public function manage(Request $request, Renewal $renewal)
	{
		$data = $request->validate([
			'status' => ['required', Rule::in(array_keys(config('renewals.statuses')))],
			'action' => ['required', Rule::in(array_keys(config('renewals.actions')))],
			'happened_at' => 'required|date_format:Y-m-d',
			'description' => 'nullable|string|max:2000',
		], [], $this->validationAttributes());

		// "Nota" sin texto no es una gestión: es solo un cambio de estado.
		$hasEvent = $data['action'] !== 'note' || ! empty($data['description']);

		if (! $hasEvent && $data['status'] === $renewal->status)
			return back()->with('warning', 'No se registró nada: cambia el estado o escribe una observación.');

		$warning = DB::transaction(function () use ($renewal, $data, $hasEvent) {
			if ($hasEvent)
				$this->service->log($renewal, $data['action'], $data['description'] ?? null, $data['happened_at']);

			return $this->service->changeStatus($renewal, $data['status']);
		});

		$response = back()->with('message', 'Gestión registrada para ' . $renewal->client_name . '.');

		return $warning ? $response->with('warning', $warning) : $response;
	}

	public function destroy(Renewal $renewal)
	{
		$renewal->delete();

		return redirect()->route('admin.renewals.index')->with('message', 'Renovación eliminada.');
	}

	public function massDestroy(Request $request)
	{
		$request->validate(['ids' => 'required|array']);

		// Uno a uno y no en masa: el evento "deleting" libera el enlace con
		// el período anterior.
		Renewal::whereIn('id', $request->ids)->get()->each->delete();

		return response(null, Response::HTTP_NO_CONTENT);
	}

	/**
	 * Sale documents issued in the platform for a client (for the form).
	 */
	public function documents(Request $request)
	{
		$client = Client::withTrashed()->findOrFail($request->client_id);
		$document = ClientMatcher::normalize($client->document);

		$sales = Sale::with('products.product')->where('client_id', $client->id)->orderByDesc('registered_at')->get()
			->map(function ($sale) {
				return [
					'value' => 'sale:' . $sale->id,
					'text' => ($sale->invoice_type === 'factura' ? 'Factura ' : 'Nota ') . $sale->invoice_number . ' — ' . $sale->registered_at->format('d/m/Y'),
					'date' => $sale->registered_at->toDateString(),
					'trello' => $sale->trello,
					'products' => $sale->products->filter(function ($line) { return $line->product; })
						->map(function ($line) {
							return ['id' => $line->product_id, 'quantity' => $line->quantity, 'annual' => $line->product->group === 'annual'];
						})->values(),
				];
			})->toBase();

		// Los documentos administrativos no guardan client_id: se cruzan por RIF.
		$documents = $document === '' ? collect() : AdministrativeDocument::where('type', AdministrativeDocument::TYPE_INVOICE)
			->orderByDesc('number')->get()->toBase()
			->filter(function ($doc) use ($document) {
				return ClientMatcher::normalize($doc->data['client_document'] ?? '') === $document;
			})
			->map(function ($doc) {
				return [
					'value' => 'doc:' . $doc->id,
					'text' => 'Nota de Entrega ' . $doc->formatted_number . ' — ' . $doc->created_at->format('d/m/Y'),
					'date' => $doc->created_at->toDateString(),
					'trello' => null,
					'products' => [],
				];
			});

		return response()->json($sales->merge($documents->values())->values());
	}

	protected function filters(Request $request): array
	{
		$filters = $request->validate([
			'view' => 'nullable|in:pending,all',
			'client' => 'nullable|integer',
			'brand' => 'nullable|integer',
			'status' => ['nullable', Rule::in(array_keys(config('renewals.statuses')))],
			'month' => 'nullable|date_format:Y-m',
			'start_date' => 'nullable|date_format:Y-m-d',
			'final_date' => 'nullable|date_format:Y-m-d',
		], [], $this->validationAttributes());

		$filters['view'] = $filters['view'] ?? 'pending';

		return $filters;
	}

	/**
	 * Pending: the most urgent first. All: the most recent first.
	 */
	protected function filtered(array $filters, int $window)
	{
		$query = Renewal::query();

		if ($filters['view'] === 'pending')
			$query->dueWithin($window);
		else
			$query->orderByDesc('renews_at')->orderBy('client_title');

		if (! empty($filters['client']))
			$query->where('client_id', $filters['client']);

		if (! empty($filters['brand']))
			$query->where('brand_id', $filters['brand']);

		if (! empty($filters['status']))
			$query->where('status', $filters['status']);

		if (! empty($filters['month'])) {
			$month = Carbon::createFromFormat('!Y-m', $filters['month']);
			$query->whereBetween('renews_at', [$month->toDateString(), $month->copy()->endOfMonth()->toDateString()]);
		}

		if (! empty($filters['start_date']))
			$query->whereDate('renews_at', '>=', $filters['start_date']);

		if (! empty($filters['final_date']))
			$query->whereDate('renews_at', '<=', $filters['final_date']);

		return $query;
	}

	/**
	 * Brands for the filter: the ones with renewals first, most used on top,
	 * each with its count. The rest go last, disabled.
	 */
	protected function brandOptions()
	{
		$totals = Renewal::groupBy('brand_id')->selectRaw('brand_id, count(*) as total')->pluck('total', 'brand_id');

		return Brand::withTrashed()
			->where(function ($q) use ($totals) {
				$q->whereNull('deleted_at')->orWhereIn('id', $totals->keys());
			})
			->get()
			->each(function ($brand) use ($totals) {
				$brand->renewals_total = (int) ($totals[$brand->id] ?? 0);
			})
			->sortBy([['renewals_total', 'desc'], ['title', 'asc']])
			->values();
	}

	protected function formData(Renewal $renewal): array
	{
		// Un cliente o marca eliminados deben seguir visibles en sus renovaciones.
		$clients = Client::orderBy('title')->get();
		if ($renewal->client && ! $clients->contains('id', $renewal->client_id))
			$clients->push($renewal->client);

		$brands = Brand::orderBy('title')->get();
		if ($renewal->brand && ! $brands->contains('id', $renewal->brand_id))
			$brands->push($renewal->brand);

		$products = Product::with('brand')->orderBy('title')->get();

		return compact('renewal', 'clients', 'brands', 'products');
	}

	protected function validated(Request $request, ?Renewal $renewal = null): array
	{
		$data = $request->validate([
			'client_id' => 'nullable|required_without:new_client_document|integer|exists:clients,id',
			'new_client_title' => 'nullable|required_with:new_client_document|string|max:100',
			'new_client_document' => 'nullable|required_with:new_client_title|string|max:20',
			'new_client_email' => 'nullable|email|max:100',
			'new_client_phone' => 'nullable|string|max:30',
			'brand_id' => 'required|integer|exists:brands,id',
			'product_id' => 'nullable|integer|exists:products,id',
			'product_title' => 'required|string|max:190',
			'quantity' => 'required|integer|min:1|max:100000',
			'term_years' => 'required|integer|min:1|max:10',
			'dispatched_at' => 'required|date_format:Y-m-d',
			'renews_at' => 'required|date_format:Y-m-d|after:dispatched_at',
			'document_ref' => ['nullable', 'regex:/^(sale|doc):\d+$/'],
			'external_document' => 'nullable|string|max:100',
			'trello' => ['nullable', 'string', 'max:500', 'regex:/^https?:\/\//i'],
			'notes' => 'nullable|string|max:5000',
		], [
			'client_id.required_without' => 'Selecciona un cliente o registra uno nuevo.',
			'trello.regex' => 'El enlace de Trello debe comenzar con http:// o https://',
		], $this->validationAttributes());

		$data['sale_id'] = null;
		$data['administrative_document_id'] = null;
		if (! empty($data['document_ref'])) {
			[$type, $id] = explode(':', $data['document_ref']);
			$column = $type === 'sale' ? 'sale_id' : 'administrative_document_id';

			$valid = $type === 'sale'
				? Sale::whereKey($id)->exists()
				: AdministrativeDocument::where('type', AdministrativeDocument::TYPE_INVOICE)->whereKey($id)->exists();
			// Si ya estaba asociado se conserva, aunque luego lo eliminaran.
			if (! $valid && ! ($renewal && (int) $renewal->$column === (int) $id))
				throw ValidationException::withMessages(['document_ref' => 'El documento de venta seleccionado ya no existe.']);

			$data[$column] = (int) $id;
			$data['external_document'] = null;
		}
		unset($data['document_ref']);

		return $data;
	}

	/**
	 * Resolve the client (existing or new) and its snapshot.
	 */
	protected function withClient(array $data): array
	{
		$client = ! empty($data['client_id'])
			? Client::withTrashed()->findOrFail($data['client_id'])
			: (new ClientMatcher)->findOrCreate([
				'title' => $data['new_client_title'],
				'document' => $data['new_client_document'],
				'email' => $data['new_client_email'] ?? null,
				'phone' => $data['new_client_phone'] ?? null,
			]);

		unset($data['new_client_title'], $data['new_client_document'], $data['new_client_email'], $data['new_client_phone']);

		return array_merge($data, [
			'client_id' => $client->id,
			'client_title' => $client->title,
			'client_document' => $client->document,
		]);
	}

	protected function validationAttributes(): array
	{
		return [
			'client_id' => 'cliente',
			'new_client_title' => 'nombre del cliente nuevo',
			'new_client_document' => 'RIF / cédula del cliente nuevo',
			'new_client_email' => 'correo del cliente nuevo',
			'new_client_phone' => 'teléfono del cliente nuevo',
			'brand_id' => 'marca',
			'product_title' => 'producto',
			'quantity' => 'cantidad',
			'term_years' => 'vigencia',
			'dispatched_at' => 'fecha de despacho',
			'renews_at' => 'fecha de renovación',
			'status' => 'estado',
			'action' => 'acción',
			'happened_at' => 'fecha',
			'description' => 'observaciones',
			'view' => 'vista',
			'client' => 'cliente',
			'brand' => 'marca',
			'month' => 'mes',
			'start_date' => 'desde',
			'final_date' => 'hasta',
		];
	}
}
