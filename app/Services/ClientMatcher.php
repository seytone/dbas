<?php

namespace App\Services;

use App\Models\Client;
use Illuminate\Support\Str;

/**
 * Finds registered clients by RIF / cédula regardless of how it was typed
 * ("J-12345678-9", "J123456789", "j 12.345.678-9").
 *
 * The clients are indexed once by document, so each lookup is direct even
 * with thousands of clients and rows.
 */
class ClientMatcher
{
	/** @var array normalized document => Client[] (oldest first) */
	protected $byDocument = [];

	/** @var array document number without letter => Client[] (oldest first) */
	protected $byNumber = [];

	/** @var int */
	protected $count = 0;

	public function __construct()
	{
		foreach (Client::orderBy('id')->get() as $client)
			$this->index($client);
	}

	public static function normalize($document): string
	{
		return preg_replace('/[^A-Z0-9]/', '', Str::upper(Str::ascii((string) $document)));
	}

	protected static function number(string $normalized): string
	{
		return ltrim($normalized, 'VEJGPC');
	}

	protected static function hasLetter(string $normalized): bool
	{
		return ctype_alpha(substr($normalized, 0, 1));
	}

	protected function index(Client $client): void
	{
		$doc = static::normalize($client->document);
		$this->count++;
		if ($doc === '')
			return;

		$this->byDocument[$doc][] = $client;
		if (($number = static::number($doc)) !== '')
			$this->byNumber[$number][] = $client;
	}

	/**
	 * Returns ['client' => ?Client, 'warning' => ?string].
	 */
	public function find($document): array
	{
		$doc = static::normalize($document);
		if ($doc === '')
			return ['client' => null, 'warning' => null];

		if ($exact = $this->byDocument[$doc] ?? null)
			return [
				'client' => $exact[0],
				'warning' => count($exact) > 1 ? 'Hay ' . count($exact) . ' clientes con este RIF; se usará el más antiguo' : null,
			];

		// Mismo número pero uno de los dos sin la letra inicial. Si ambos
		// tienen letra y difiere (V / J), son personas distintas.
		$number = static::number($doc);
		$hasLetter = static::hasLetter($doc);
		$loose = array_values(array_filter($this->byNumber[$number] ?? [], function ($c) use ($hasLetter) {
			return $hasLetter !== static::hasLetter(static::normalize($c->document));
		}));

		if (count($loose) === 1)
			return [
				'client' => $loose[0],
				'warning' => 'Coincide con "' . $loose[0]->title . '" (' . $loose[0]->document . ') salvo por la letra del RIF',
			];

		return ['client' => null, 'warning' => null];
	}

	/**
	 * Return the client for this document, creating it when it doesn't exist.
	 */
	public function findOrCreate(array $data): Client
	{
		$client = $this->find($data['document'])['client'];
		if ($client)
			return $client;

		$client = Client::create([
			'code' => 'CLI-' . time() . '-' . ($this->count + 1),
			'title' => $data['title'],
			'document' => $data['document'],
			'email' => $data['email'] ?? null,
			'phone' => $data['phone'] ?? null,
			'address' => $data['address'] ?? null,
		]);
		$this->index($client);

		return $client;
	}
}
