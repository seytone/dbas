<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

use App\Exports\RenewalsTemplateExport;
use App\Services\RenewalImportService;
use Maatwebsite\Excel\Facades\Excel;

class RenewalImportController extends Controller
{
	const SESSION_KEY = 'renewals_import_file';

	public function create()
	{
		return view('admin.renewals.import');
	}

	public function template()
	{
		return Excel::download(new RenewalsTemplateExport, 'plantilla_renovaciones.xlsx');
	}

	/**
	 * Read the file and show what would be imported. Nothing is saved yet.
	 */
	public function preview(Request $request, RenewalImportService $importer)
	{
		$this->extendTimeLimit();

		$request->validate(['excel' => 'required|file|mimes:xlsx,xls|max:5120'], [], ['excel' => 'archivo Excel']);

		$this->discard($request);
		$file = $request->file('excel')->store('renewal-imports', 'local');

		try {
			$rows = $importer->analyze(Storage::disk('local')->path($file));
		} catch (\Throwable $e) {
			report($e);
			Storage::disk('local')->delete($file);
			return redirect()->route('admin.renewals.import.create')->with('error', 'No se pudo leer el archivo. Verifica que sea un Excel válido basado en la plantilla.');
		}

		$request->session()->put(self::SESSION_KEY, $file);

		return view('admin.renewals.import', compact('rows'));
	}

	public function confirm(Request $request, RenewalImportService $importer)
	{
		$this->extendTimeLimit();

		$file = $request->session()->get(self::SESSION_KEY);

		if (! $file || ! Storage::disk('local')->exists($file))
			return redirect()->route('admin.renewals.import.create')->with('error', 'La vista previa venció. Vuelve a cargar el archivo.');

		try {
			$result = $importer->import(Storage::disk('local')->path($file));
		} catch (\Throwable $e) {
			report($e);
			return redirect()->route('admin.renewals.import.create')->with('error', 'Ocurrió un error durante la importación y no se guardó ningún registro.');
		}

		$this->discard($request);

		return redirect()->route('admin.renewals.index')->with('message', sprintf(
			'Importación completada: %d registros cargados y %d períodos siguientes generados. Omitidos: %d duplicados y %d con errores.',
			$result['imported'], $result['generated'], $result['duplicates'], $result['errors']
		));
	}

	/**
	 * Un Excel grande con miles de clientes registrados puede pasar de los 30 s
	 * por defecto en un hosting compartido.
	 */
	protected function extendTimeLimit(): void
	{
		if (function_exists('set_time_limit'))
			@set_time_limit(300);
	}

	protected function discard(Request $request): void
	{
		if ($file = $request->session()->pull(self::SESSION_KEY))
			Storage::disk('local')->delete($file);
	}
}
