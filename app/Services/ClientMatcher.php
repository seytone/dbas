<?php

namespace App\Services;

use App\Models\Client;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Finds registered clients by RIF / cédula regardless of how it was typed
 * ("J-12345678-9", "J123456789", "j 12.345.678-9").
 */
class ClientMatcher
{
	/** @var Collection */
	protected $clients;

	public function __construct()
	{
		$this->clients = Client::orderBy('id')->get();
	}

	public static function normalize($document): string
	{
		return preg_replace('/[^A-Z0-9]/', '', Str::upper(Str::ascii((string) $document)));
	}

	/**
	 * Returns ['client' => ?Client, 'warning' => ?string].
	 */
	public function find($document): array
	{
		$doc = static::normalize($document);
		if ($doc === '')
			return ['client' => null, 'warning' => null];

		$exact = $this->clients->filter(function ($c) use ($doc) {
			return static::normalize($c->document) === $doc;
		});

		if ($exact->isNotEmpty())
			return [
				'client' => $exact->first(),
				'warning' => $exact->count() > 1 ? 'Hay ' . $exact->count() . ' clientes con este RIF; se usará el más antiguo' : null,
			];

		// Mismo número pero uno de los dos sin la letra inicial. Si ambos
		// tienen letra y difiere (V / J), son personas distintas.
		$number = ltrim($doc, 'VEJGPC');
		$hasLetter = ctype_alpha(substr($doc, 0, 1));
		$loose = $this->clients->filter(function ($c) use ($number, $hasLetter) {
			$other = static::normalize($c->document);
			return $hasLetter !== ctype_alpha(substr($other, 0, 1))
				&& $number !== '' && ltrim($other, 'VEJGPC') === $number;
		});

		if ($loose->count() === 1)
			return [
				'client' => $loose->first(),
				'warning' => 'Coincide con "' . $loose->first()->title . '" (' . $loose->first()->document . ') salvo por la letra del RIF',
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
			'code' => 'CLI-' . time() . '-' . ($this->clients->count() + 1),
			'title' => $data['title'],
			'document' => $data['document'],
			'email' => $data['email'] ?? null,
			'phone' => $data['phone'] ?? null,
			'address' => $data['address'] ?? null,
		]);
		$this->clients->push($client);

		return $client;
	}
}
