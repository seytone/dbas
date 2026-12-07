<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRenewalsTables extends Migration
{
	public function up()
	{
		Schema::create('renewals', function (Blueprint $table) {
			$table->id();
			$table->foreignId('client_id')->constrained('clients');
			// Snapshot: el histórico no cambia si luego editan el cliente.
			$table->string('client_title');
			$table->string('client_document')->nullable();
			$table->foreignId('brand_id')->constrained('brands');
			$table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
			$table->string('product_title');
			$table->unsignedInteger('quantity')->default(1);
			$table->unsignedTinyInteger('term_years')->default(1);
			$table->date('dispatched_at');
			$table->date('renews_at');
			$table->string('status', 20)->default('pending');
			// Documento de venta: emitido en la plataforma o externo.
			$table->foreignId('sale_id')->nullable()->constrained('sales')->nullOnDelete();
			$table->foreignId('administrative_document_id')->nullable()->constrained('administrative_documents')->nullOnDelete();
			$table->string('external_document', 100)->nullable();
			$table->text('trello')->nullable();
			$table->text('notes')->nullable();
			// Período anterior. El unique garantiza un solo período siguiente
			// aunque dos usuarios marquen "Renovado" a la vez.
			$table->foreignId('previous_renewal_id')->nullable()->unique()->constrained('renewals')->nullOnDelete();
			$table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
			$table->timestamps();
			$table->softDeletes();

			$table->index(['status', 'renews_at']);
			$table->index('renews_at');
		});

		Schema::create('renewal_events', function (Blueprint $table) {
			$table->id();
			$table->foreignId('renewal_id')->constrained('renewals')->cascadeOnDelete();
			$table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
			$table->string('action', 20);
			$table->date('happened_at');
			$table->text('description')->nullable();
			$table->timestamps();
		});

		Schema::create('renewal_settings', function (Blueprint $table) {
			$table->id();
			$table->unsignedSmallInteger('window_days')->default(30);
			$table->boolean('digest_enabled')->default(true);
			$table->string('digest_frequency', 20)->default('weekly');
			$table->unsignedSmallInteger('digest_every_days')->nullable();
			// Fecha a partir de la cual se cuentan los períodos del resumen.
			$table->date('digest_start_date');
			$table->json('digest_users');
			$table->json('digest_roles');
			$table->timestamps();
		});

		Schema::create('renewal_digests', function (Blueprint $table) {
			$table->id();
			// Unique: un período genera un solo resumen.
			$table->date('digest_date')->unique();
			$table->unsignedSmallInteger('window_days');
			$table->json('items');
			$table->unsignedInteger('items_count')->default(0);
			$table->timestamps();
		});

		// Tabla estándar de notificaciones de Laravel.
		Schema::create('notifications', function (Blueprint $table) {
			$table->uuid('id')->primary();
			$table->string('type');
			$table->morphs('notifiable');
			$table->text('data');
			$table->timestamp('read_at')->nullable();
			$table->timestamps();
		});
	}

	public function down()
	{
		Schema::dropIfExists('notifications');
		Schema::dropIfExists('renewal_digests');
		Schema::dropIfExists('renewal_settings');
		Schema::dropIfExists('renewal_events');
		Schema::dropIfExists('renewals');
	}
}
