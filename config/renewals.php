<?php

return [

	// El servidor trabaja en UTC; los vencimientos se miden con la fecha de
	// Venezuela para que "hoy" no cambie a las 8 de la noche.
	'timezone' => 'America/Caracas',

	'statuses' => [
		'pending'     => ['label' => 'Sin contactar', 'badge' => 'secondary'],
		'in_progress' => ['label' => 'En gestión',    'badge' => 'primary'],
		'renewed'     => ['label' => 'Renovado',      'badge' => 'success'],
		'declined'    => ['label' => 'No renovó',     'badge' => 'danger'],
	],

	// Acciones que el usuario puede registrar en la bitácora.
	'actions' => [
		'note'     => 'Nota',
		'call'     => 'Llamada',
		'email'    => 'Correo',
		'whatsapp' => 'WhatsApp',
		'quote'    => 'Cotización enviada',
		'meeting'  => 'Reunión / visita',
	],

	// Acciones que registra el sistema.
	'system_actions' => [
		'created' => 'Registro creado',
		'updated' => 'Registro editado',
		'status'  => 'Cambio de estado',
		'import'  => 'Importado del histórico',
	],

	// Frecuencias del resumen interno, en días ("custom" usa el valor guardado).
	'frequencies' => [
		'daily'    => ['label' => 'Diaria',    'days' => 1],
		'weekly'   => ['label' => 'Semanal',   'days' => 7],
		'biweekly' => ['label' => 'Quincenal', 'days' => 15],
		'custom'   => ['label' => 'Otra (cada N días)', 'days' => null],
	],
];
