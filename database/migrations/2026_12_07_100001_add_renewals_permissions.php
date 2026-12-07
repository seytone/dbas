<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AddRenewalsPermissions extends Migration
{
	protected $permissions = ['manage_renewals', 'manage_renewals_config'];

	public function up()
	{
		app(PermissionRegistrar::class)->forgetCachedPermissions();

		foreach ($this->permissions as $name)
			Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);

		// Solo el Superadmin arranca con acceso; el resto de los roles se
		// asignan desde el panel.
		$admin = Role::where('name', 'Superadmin')->where('guard_name', 'web')->first();
		if ($admin)
			$admin->givePermissionTo($this->permissions);

		DB::table('renewal_settings')->insert([
			'window_days'       => 30,
			'digest_enabled'    => true,
			'digest_frequency'  => 'weekly',
			// El lunes de esta semana: los resúmenes semanales caen en lunes.
			'digest_start_date' => Carbon::now('America/Caracas')->startOfWeek(Carbon::MONDAY)->toDateString(),
			'digest_users'      => json_encode([]),
			'digest_roles'      => json_encode($admin ? [$admin->id] : []),
			'created_at'        => now(),
			'updated_at'        => now(),
		]);

		app(PermissionRegistrar::class)->forgetCachedPermissions();
	}

	public function down()
	{
		Permission::whereIn('name', $this->permissions)->get()->each->delete();
		DB::table('renewal_settings')->delete();
		app(PermissionRegistrar::class)->forgetCachedPermissions();
	}
}
