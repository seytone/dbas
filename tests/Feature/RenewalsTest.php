<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Client;
use App\Models\Renewal;
use App\Models\RenewalDigest;
use App\Models\RenewalSetting;
use App\Services\ClientMatcher;
use App\Services\RenewalDigestService;
use App\Services\RenewalImportService;
use App\Services\RenewalService;
use App\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

/**
 * Corre sobre la base "bitsales_test" (ver phpunit.xml), ya migrada. Cada
 * prueba se revierte al terminar.
 */
class RenewalsTest extends TestCase
{
	use DatabaseTransactions;

	protected function setUp(): void
	{
		parent::setUp();
		$this->assertSame('bitsales_test', config('database.connections.mysql.database'));
		Carbon::setTestNow('2026-12-07 15:00:00');
		RenewalDigest::query()->delete();
		Renewal::query()->get()->each->forceDelete();
		RenewalSetting::current()->update([
			'window_days' => 30, 'digest_enabled' => false, 'digest_frequency' => 'weekly',
			'digest_start_date' => '2026-12-07', 'digest_users' => [], 'digest_roles' => [],
		]);
	}

	protected function tearDown(): void
	{
		Carbon::setTestNow();
		parent::tearDown();
	}

	protected function user(array $permissions = ['manage_renewals', 'view_dashboard']): User
	{
		$user = User::create(['name' => 'Ana', 'lastname' => 'Prueba', 'email' => uniqid() . '@test.test', 'password' => 'secret123']);
		$user->givePermissionTo($permissions);
		return User::find($user->id);
	}

	protected function client($document = null): Client
	{
		return Client::create(['code' => uniqid(), 'title' => 'Cliente ACME', 'document' => $document ?: 'J-' . random_int(10000000, 99999999) . '-1']);
	}

	protected function renewal(array $data = []): Renewal
	{
		$client = isset($data['client_id']) ? Client::find($data['client_id']) : $this->client();
		return app(RenewalService::class)->create($data + [
			'client_id' => $client->id, 'client_title' => $client->title, 'client_document' => $client->document,
			'brand_id' => Brand::firstOrCreate(['title' => 'ESET'], ['description' => 'x'])->id,
			'product_title' => 'ESET NOD32', 'quantity' => 5, 'term_years' => 1,
			'dispatched_at' => '2025-12-20', 'renews_at' => '2026-12-20',
		]);
	}

	protected function payload(array $data = []): array
	{
		return $data + [
			'brand_id' => Brand::firstOrCreate(['title' => 'ESET'], ['description' => 'x'])->id, 'product_title' => 'ESET', 'quantity' => 1,
			'term_years' => 1, 'dispatched_at' => '2026-01-01', 'renews_at' => '2027-01-01',
		];
	}

	protected function manage(Renewal $renewal, array $data = [])
	{
		return $this->post(route('admin.renewals.manage', $renewal), $data + ['status' => $renewal->status, 'action' => 'note', 'happened_at' => '2026-12-07']);
	}

	public function testPermissions()
	{
		$this->get('/admin/renewals')->assertRedirect('/login');
		$this->actingAs($this->user(['view_dashboard']));
		$this->get('/admin/renewals')->assertForbidden();
		$this->get('/admin/dashboard')->assertOk()->assertDontSee('Renovaciones próximas');

		$this->actingAs($this->user());
		$this->get('/admin/renewals/settings')->assertForbidden();
		$this->put('/admin/renewals/settings')->assertForbidden();
		$this->get('/admin/renewals/import')->assertForbidden();
	}

	public function testEveryScreenRenders()
	{
		$this->actingAs($this->user(['manage_renewals', 'manage_renewals_config', 'view_dashboard']));
		$renewal = $this->renewal();
		$routes = ['', '/pending', '/history', '/history?client_id=' . $renewal->client_id, '/create', '/' . $renewal->id, "/$renewal->id/edit", '/digests', '/settings', '/import', '/documents?client_id=' . $renewal->client_id];
		foreach ($routes as $route)
			$this->get('/admin/renewals' . $route)->assertOk();
		$this->get('/admin/renewals/import/template')->assertOk();
		$this->get('/admin/dashboard')->assertOk()->assertSee('Renovaciones próximas')->assertSee('Cliente ACME');
	}

	public function testUserWithoutDashboardLandsOnPending()
	{
		$this->actingAs($this->user(['manage_renewals']));
		$this->get('/admin/dashboard')->assertRedirect(route('admin.renewals.pending'));
	}

	public function testCreateWithNewClientReusesExistingRif()
	{
		$this->actingAs($this->user());
		$client = $this->client('J-31234567-8');
		$this->post('/admin/renewals', $this->payload(['new_client_title' => 'Otro', 'new_client_document' => 'j312345678']))->assertSessionHasNoErrors();
		$this->assertSame($client->id, Renewal::first()->client_id);
		$this->post('/admin/renewals', $this->payload(['new_client_title' => 'Nuevo', 'new_client_document' => 'V-99887766']))->assertSessionHasNoErrors();
		$this->assertDatabaseHas('clients', ['title' => 'Nuevo', 'document' => 'V-99887766']);
	}

	public function testValidation()
	{
		$this->actingAs($this->user());
		$this->post('/admin/renewals', $this->payload())->assertSessionHasErrors('client_id');
		$id = $this->client()->id;
		$this->post('/admin/renewals', $this->payload(['client_id' => $id, 'trello' => 'javascript:alert(1)']))->assertSessionHasErrors('trello');
		$this->post('/admin/renewals', $this->payload(['client_id' => $id, 'renews_at' => '2025-01-01']))->assertSessionHasErrors('renews_at');
		$this->post('/admin/renewals', $this->payload(['client_id' => $id, 'document_ref' => 'sale:999999']))->assertSessionHasErrors('document_ref');
	}

	public function testUpdateIsLogged()
	{
		$this->actingAs($this->user());
		$r = $this->renewal();
		$data = $this->payload(['client_id' => $r->client_id, 'quantity' => 9]);
		$this->put("/admin/renewals/$r->id", $data)->assertSessionHasNoErrors();
		$this->put("/admin/renewals/$r->id", $data);
		$this->assertSame(9, $r->fresh()->quantity);
		$this->assertSame(1, $r->events()->where('action', 'updated')->count());
	}

	public function testFilters()
	{
		$this->actingAs($this->user());
		$this->renewal(['product_title' => 'PROD-DIC']);
		$this->renewal(['product_title' => 'PROD-ENE', 'renews_at' => '2027-01-31', 'status' => 'in_progress']);
		$this->get('/admin/renewals?month=2027-01')->assertSee('PROD-ENE')->assertDontSee('PROD-DIC');
		$this->get('/admin/renewals?status=pending')->assertSee('PROD-DIC')->assertDontSee('PROD-ENE');
		$this->get('/admin/renewals?start_date=2026-12-21&final_date=2027-02-01')->assertSee('PROD-ENE')->assertDontSee('PROD-DIC');
		$this->get('/admin/renewals?brand=999999')->assertDontSee('PROD-DIC');
	}

	public function testRenewedCreatesExactlyOneNextPeriod()
	{
		$this->actingAs($this->user());
		$r = $this->renewal(['term_years' => 2]);
		$this->manage($r, ['status' => 'renewed']);
		$this->manage($r, ['status' => 'renewed']);
		$this->assertSame(2, Renewal::count());
		$next = $r->next()->first();
		$this->assertSame('2028-12-20', $next->renews_at->toDateString());
		$this->assertSame('pending', $next->status);

		// Revertir lo elimina y volver a marcar lo regenera.
		$this->manage($r->fresh(), ['status' => 'in_progress']);
		$this->assertSame(1, Renewal::count());
		$this->manage($r->fresh(), ['status' => 'renewed']);
		$this->assertSame(2, Renewal::count());

		// Con gestión registrada en el siguiente, no se borra.
		$this->manage($r->next()->first(), ['action' => 'call', 'description' => 'hola']);
		$this->manage($r->fresh(), ['status' => 'declined'])->assertSessionHas('warning');
		$this->assertSame(2, Renewal::count());
	}

	public function testManageLogsContactAndStatus()
	{
		$user = $this->user();
		$this->actingAs($user);
		$r = $this->renewal();
		$this->manage($r)->assertSessionHas('warning');
		$this->manage($r, ['status' => 'in_progress', 'action' => 'call', 'description' => 'No contestó', 'happened_at' => '2026-12-05']);
		$this->assertDatabaseHas('renewal_events', ['renewal_id' => $r->id, 'user_id' => $user->id, 'action' => 'call', 'happened_at' => '2026-12-05']);
		$this->assertDatabaseHas('renewal_events', ['renewal_id' => $r->id, 'action' => 'status', 'description' => 'Sin contactar → En gestión']);
	}

	public function testPendingWindow()
	{
		$this->renewal(['product_title' => 'limite', 'renews_at' => '2027-01-06']);
		$this->renewal(['product_title' => 'fuera', 'renews_at' => '2027-01-07']);
		$this->renewal(['product_title' => 'vencida', 'renews_at' => '2026-01-01', 'status' => 'in_progress']);
		$this->renewal(['product_title' => 'cerrada', 'status' => 'declined']);
		$this->assertSame(['vencida', 'limite'], Renewal::dueWithin(30)->pluck('product_title')->all());

		// 02:00 UTC del día 8 sigue siendo el 7 en Caracas.
		Carbon::setTestNow('2026-12-08 02:00:00');
		$this->assertSame('2026-12-07', Renewal::today()->toDateString());
	}

	public function testDigestIsGeneratedOncePerPeriodAndMarkedAsRead()
	{
		$user = $this->user();
		$outsider = $this->user(['view_dashboard']);
		RenewalSetting::current()->update(['digest_enabled' => true, 'digest_users' => [$user->id, $outsider->id]]);
		$service = app(RenewalDigestService::class);

		$this->assertNull($service->generateIfDue(), 'sin renovaciones no hay resumen');
		$this->renewal();
		$this->actingAs($user);
		$this->get('/admin/dashboard')->assertOk()->assertSee('Resumen de renovaciones del 07/12/2026');
		$this->get('/admin/dashboard');
		$this->assertSame(1, RenewalDigest::count());
		$this->assertSame(1, $user->unreadNotifications()->count());
		$this->assertSame(0, $outsider->notifications()->count());

		$this->get(route('admin.renewals.digests.show', RenewalDigest::first()))->assertOk()->assertSee('Cliente ACME');
		$this->assertSame(0, $user->unreadNotifications()->count());

		Carbon::setTestNow('2026-12-13 15:00:00');
		$this->assertNull($service->generateIfDue());
		// Nadie entró el lunes 14: el del martes cuenta como el del lunes.
		Carbon::setTestNow('2026-12-15 15:00:00');
		$this->assertSame('2026-12-14', $service->generateIfDue()->digest_date->toDateString());
		$this->artisan('renewals:digest')->assertExitCode(0);
		$this->assertSame(2, RenewalDigest::count());
		$this->post(route('admin.renewals.digests.read_all'));
		$this->assertSame(0, $user->unreadNotifications()->count());
	}

	public function testSettings()
	{
		$user = $this->user(['manage_renewals', 'manage_renewals_config']);
		$this->actingAs($user);
		$this->renewal(['renews_at' => '2027-01-05', 'product_title' => 'VENTANA']);
		$data = ['window_days' => 15, 'digest_frequency' => 'custom', 'digest_start_date' => '2026-12-07', 'digest_users' => [$user->id]];
		$this->put('/admin/renewals/settings', $data)->assertSessionHasErrors('digest_every_days');
		$this->put('/admin/renewals/settings', $data + ['digest_every_days' => 3])->assertSessionHasNoErrors();
		$this->assertSame(3, RenewalSetting::current()->digestDays());
		$this->assertFalse(RenewalSetting::current()->digest_enabled);
		$this->get('/admin/renewals/pending')->assertDontSee('VENTANA');
		$this->put('/admin/renewals/settings', ['window_days' => 30, 'digest_every_days' => 3] + $data);
		$this->get('/admin/renewals/pending')->assertSee('VENTANA');
	}

	public function testDeletedRecords()
	{
		$this->actingAs($this->user());
		$r = $this->renewal();
		$this->manage($r, ['status' => 'renewed']);
		Client::find($r->client_id)->delete();
		foreach (['', '/pending', "/$r->id", "/$r->id/edit", '/history?client_id=' . $r->client_id] as $route)
			$this->get('/admin/renewals' . $route)->assertOk();
		$this->delete('/admin/renewals/mass_destroy', ['ids' => Renewal::pluck('id')->all()])->assertNoContent();
		$this->assertSame(0, Renewal::count());
	}

	public function testClientMatcher()
	{
		$a = $this->client('J-40111222-3');
		$b = $this->client('87654321');
		$m = new ClientMatcher;
		$this->assertSame($a->id, $m->find('j 40.111.222-3')['client']->id);
		$this->assertNull($m->find('V-40111222-3')['client']);
		$this->assertSame($b->id, $m->find('V-87.654.321')['client']->id);
		$this->assertNotNull($m->find('V-87.654.321')['warning']);
	}

	protected function excel(array $rows): string
	{
		$book = new Spreadsheet;
		$book->getActiveSheet()->setTitle('KASPERSKY')->fromArray(array_merge([['CONTROL DE RENOVACIONES'],
			['Cliente', 'RIF', 'Producto', 'Fecha de despacho', 'Fecha de renovación', 'Estado', 'Trello', 'Observaciones']], $rows));
		$path = tempnam(sys_get_temp_dir(), 'ren') . '.xlsx';
		(new Xlsx($book))->save($path);
		return $path;
	}

	public function testImport()
	{
		$this->actingAs($this->user(['manage_renewals', 'manage_renewals_config']));
		$path = $this->excel([
			['Uno CA', 'J-70000001-1', 'KES 2025', '10/03/2024', '10/03/2025', 'Renovado', 'https://trello.com/c/x', 'ok'],
			['Uno CA', 'J700000011', 'KES 2026 nuevo', 45726, 46097, 'Renovado', 'sin link', null], // seriales de Excel
			['Dos CA', 'J-70000002-1', 'KES', '31/02/2025', null, 'Renovado', null, null],
			['Tres CA', 'J-70000003-1', 'KES', '01/05/2025', null, 'cualquiera', null, null],
			['Cuatro CA', 'J-70000004-1', 'KES', '01/05/2025', null, null, null, null],
			['Cuatro CA', 'J-70000004-1', 'KES', '01/05/2025', null, null, null, null],
			[null, null, null, null, null, null, null, null],
		]);
		$upload = new UploadedFile($path, 'h.xlsx', null, null, true);
		$before = Client::count();
		$this->post('/admin/renewals/import', ['excel' => $upload])->assertOk()->assertSee('Se cargarán 3 registros')->assertSee('1 duplicados y 2 con errores');
		$this->assertSame($before, Client::count(), 'la vista previa no guarda nada');

		$this->post('/admin/renewals/import/confirm')->assertRedirect(route('admin.renewals.index'));
		$this->assertSame($before + 2, Client::count());
		// 3 cargadas + el 2027 de "Uno": su 2025 encadena con el 2026 del archivo.
		$this->assertSame(4, Renewal::count());
		$first = Renewal::where('product_title', 'KES 2025')->first();
		$this->assertSame('KES 2026 nuevo', $first->next->product_title);
		$this->assertSame('2027', $first->next->next->renews_at->format('Y'));
		$this->assertSame('KASPERSKY', strtoupper($first->brand->title));
		$this->post('/admin/renewals/import/confirm')->assertSessionHas('error');

		$again = app(RenewalImportService::class)->import($path);
		$this->assertSame(0, $again['imported']);
		$this->assertSame(0, $again['generated']);
		$this->assertSame(4, Renewal::count());
	}

	public function testImportRejectsGarbage()
	{
		$this->actingAs($this->user(['manage_renewals', 'manage_renewals_config']));
		$this->post('/admin/renewals/import', ['excel' => UploadedFile::fake()->create('x.pdf', 5)])->assertSessionHasErrors('excel');
	}
}
