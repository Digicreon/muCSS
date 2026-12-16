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
	 * Write the palette as CSS: a variable per shade (--mu-color-{family}-{shade}), then text, background and border
	 * classes (.c-*, .bg-*, .border-*). A background class takes white or black text, whichever contrasts most.
	 * The colors do not change with the light or dark mode.
	 * @param	array	$palette	Palette, as returned by compute().
	 * @return	string
	 */
	public static function css(array $palette): string {
		$vars = $c = $bg = $border = '';
		foreach ($palette as $family => $shades) {
			$vars .= "\t/* $family */\n";
			foreach ($shades as $shade => $hex) {
				$name = "$family-$shade";
				$text = (MuColor::contrast($hex, '#fff') >= MuColor::contrast($hex, '#000')) ? '#fff' : '#000';
				$vars .= "\t--mu-color-$name: $hex;\n";
				$c .= ".c-$name { color: var(--mu-color-$name); }\n";
				$bg .= ".bg-$name { background-color: var(--mu-color-$name); color: $text; }\n";
				$border .= ".border-$name { border-color: var(--mu-color-$name); }\n";
			}
		}
		return "/* Palette: " . count($palette) . " families of " . count(reset($palette)) . " shades, the same in light and dark modes. */\n"
		       . ":root {\n$vars}\n\n/* Text color */\n$c\n/* Background color, with a readable text color */\n$bg\n/* Border color */\n$border";
	}

	/**
	 * Chroma of a family at any lightness: the shade intensity is interpolated between the two nearest shades.
	 * At the lightness of a shade, it gives the chroma of that shade.
	 * @param	array	$rules	Palette rules, as returned by readRules().
	 * @param	float	$hue	Hue of the family, in degrees.
	 * @param	float	$intensity	Intensity of the family.
	 * @param	float	$l	Lightness, 0..1.
	 * @return	float
	 */
	public static function chromaAt(array $rules, float $hue, float $intensity, float $l): float {
		static $max = [];
		$key = "$l|$hue";
		$max[$key] ??= MuColor::maxChroma($l, 1, $hue);
		return $max[$key] * $intensity * self::shadeIntensity($rules['shades'], $l);
	}

	/**
	 * Shade intensity at any lightness, interpolated between the two nearest shades (the nearest one beyond the ends).
	 * @param	array	$shades	Shade rules.
	 * @param	float	$l	Lightness, 0..1.
	 * @return	float
	 */
	private static function shadeIntensity(array $shades, float $l): float {
		// nearest shades below and above
		$below = $above = null;
		foreach ($shades as $shade) {
			if ($shade['lightness'] <= $l && ($below === null || $shade['lightness'] > $below['lightness'])) {
				$below = $shade;
			}
			if ($shade['lightness'] >= $l && ($above === null || $shade['lightness'] < $above['lightness'])) {
				$above = $shade;
			}
		}
		if ($below === null || $above === null || $below['lightness'] == $above['lightness']) {
			return ($below ?? $above)['intensity'];
		}
		$t = ($l - $below['lightness']) / ($above['lightness'] - $below['lightness']);
		return $below['intensity'] + $t * ($above['intensity'] - $below['intensity']);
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
