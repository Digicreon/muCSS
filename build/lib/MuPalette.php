<?php
require_once __DIR__ . '/MuColor.php';

/**
 * µCSS palette: 20 color families of 19 shades (50 to 950), computed from the rules of build/mu.rules.json.
 *
 * Every shade number has the same lightness in all families, and a family keeps a single hue. The chroma of a shade is
 * the highest chroma that can be displayed (sRGB) at this lightness and hue, times the family intensity, times the
 * shade intensity: vivid families stay vivid on every shade, the lightest and darkest shades are a little softer.
 */
final class MuPalette {
	/**
	 * Read the palette rules.
	 * @param	string	$file	Path of the rules file.
	 * @return	array	The "palette" part of the rules: ['shades' => [...], 'families' => [...]].
	 * @throws	RuntimeException	If the file cannot be read or is not valid.
	 */
	public static function readRules(string $file): array {
		$json = @file_get_contents($file);
		if ($json === false) {
			throw new RuntimeException("Cannot read '$file'.");
		}
		$rules = json_decode($json, true);
		if (!is_array($rules) || !isset($rules['palette']['shades'], $rules['palette']['families'])
		    || !is_array($rules['palette']['shades']) || !is_array($rules['palette']['families'])) {
			throw new RuntimeException("'$file' has no valid 'palette' section.");
		}
		foreach ($rules['palette']['shades'] as $shade => $def) {
			if (!is_int($shade) || !is_array($def) || !self::isRatio($def['lightness'] ?? null) || !self::isRatio($def['intensity'] ?? null)) {
				throw new RuntimeException("'$file': invalid shade '$shade'.");
			}
		}
		foreach ($rules['palette']['families'] as $family => $def) {
			if (!preg_match('/^[a-z]+$/', (string)$family) || !is_array($def) || !self::isNumber($def['hue'] ?? null)
			    || $def['hue'] < 0 || $def['hue'] >= 360 || !self::isRatio($def['intensity'] ?? null)) {
				throw new RuntimeException("'$file': invalid family '$family'.");
			}
		}
		return $rules['palette'];
	}

	/**
	 * Compute the palette.
	 * @param	array	$rules	Palette rules, as returned by readRules().
	 * @return	array	Hex colors, indexed by family name, then by shade number.
	 */
	public static function compute(array $rules): array {
		$palette = [];
		foreach ($rules['families'] as $family => $def) {
			foreach ($rules['shades'] as $shade => $shadeDef) {
				$l = $shadeDef['lightness'];
				$c = MuColor::maxChroma($l, 1, $def['hue']) * $def['intensity'] * $shadeDef['intensity'];
				$palette[$family][$shade] = MuColor::oklchToHex($l, $c, $def['hue']);
			}
		}
		return $palette;
	}

	/**
	 * Tell whether a JSON value is a number.
	 * @param	mixed	$v	Value.
	 * @return	bool
	 */
	private static function isNumber(mixed $v): bool {
		return is_int($v) || is_float($v);
	}

	/**
	 * Tell whether a JSON value is a number between 0 and 1.
	 * @param	mixed	$v	Value.
	 * @return	bool
	 */
	private static function isRatio(mixed $v): bool {
		return self::isNumber($v) && $v >= 0 && $v <= 1;
	}
}
