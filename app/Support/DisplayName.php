<?php

namespace App\Support;

/**
 * Client names as shown in the renewals module. The data comes from the old
 * spreadsheet with every possible capitalization ("TODO TRACTOR C.A.",
 * "jordan bracho"); on screen they all read the same way: first letter of
 * each word in capitals, legal suffixes (C.A., S.A., SRL...) in capitals and
 * connectors (de, la, y...) in lowercase. Only the display changes: the
 * stored name stays as it was entered.
 */
class DisplayName
{
	const SUFFIXES = ['CA', 'SA', 'SRL', 'SAS', 'SC', 'RL', 'FP', 'CV', 'LLC', 'INC', 'LTD'];

	const CONNECTORS = ['de', 'del', 'la', 'las', 'los', 'el', 'y', 'e', 'en', 'para', 'por'];

	public static function format(?string $name): string
	{
		// "SUMINISTROS,C.A" -> "SUMINISTROS, C.A"
		$name = preg_replace('/,(?=\pL)/u', ', ', (string) $name);
		$name = trim(preg_replace('/\s+/u', ' ', $name));
		if ($name === '')
			return '';

		$words = explode(' ', $name);
		foreach ($words as $i => $word)
			$words[$i] = static::word($word, $i === 0);

		return implode(' ', $words);
	}

	protected static function word(string $word, bool $first): string
	{
		$core = rtrim($word, ',;');
		$tail = substr($word, strlen($core));
		$letters = mb_strtoupper(str_replace('.', '', $core));

		// "C.A.", "S.A", "SRL"; también siglas con puntos como "U.E.".
		if (! $first && (in_array($letters, static::SUFFIXES) || preg_match('/^(\pL\.){2,}\pL?$/u', $core)))
			return mb_strtoupper($core) . $tail;

		// Códigos con números ("3D", "216-B") se dejan como vienen.
		if (preg_match('/\d/', $core))
			return $word;

		$lower = mb_strtolower($word);
		if (! $first && in_array(rtrim($lower, ',;'), static::CONNECTORS))
			return $lower;

		// "M.Q.SUMINISTROS" -> "M.Q.Suministros": cada tramo con su mayúscula.
		return implode('.', array_map(function ($part) {
			return mb_convert_case($part, MB_CASE_TITLE);
		}, explode('.', $lower)));
	}
}
