<?php
/**
 * µCSS color math: sRGB, OKLab / OKLCH conversions, gamut mapping and WCAG 2 contrast.
 *
 * Used by the build (palette, theme colors) and by the theme generator. The JavaScript version of the
 * generator must reproduce these formulas exactly: same operations, same order, same rounding.
 *
 * Colors are handled as:
 * - hex strings: "#rrggbb" (lowercase on output);
 * - OKLCH arrays: [L, C, H], with L in 0..1, C >= 0, H in degrees (0..360).
 */
final class MuColor {
	/** Tolerance on the linear sRGB channels when testing whether a color can be displayed. */
	private const GAMUT_EPSILON = 0.000001;
	/** Number of halvings of the chroma interval when bringing a color into the sRGB gamut. */
	private const GAMUT_STEPS = 32;

	/**
	 * Parse a hex color.
	 * @param	string	$hex	Color in "#rgb" or "#rrggbb" form.
	 * @return	float[]	sRGB channels, 0..1.
	 * @throws	InvalidArgumentException	If the string is not a hex color.
	 */
	public static function hexToRgb(string $hex): array {
		if (!preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $hex, $m)) {
			throw new InvalidArgumentException("Invalid hex color '$hex'.");
		}
		$h = $m[1];
		if (strlen($h) === 3) {
			$h = $h[0] . $h[0] . $h[1] . $h[1] . $h[2] . $h[2];
		}
		return [
			hexdec(substr($h, 0, 2)) / 255,
			hexdec(substr($h, 2, 2)) / 255,
			hexdec(substr($h, 4, 2)) / 255,
		];
	}

	/**
	 * Write sRGB channels as a hex color. Channels are clamped to 0..1, then rounded to 8 bits.
	 * @param	float[]	$rgb	sRGB channels.
	 * @return	string	"#rrggbb".
	 */
	public static function rgbToHex(array $rgb): string {
		$out = '#';
		foreach ($rgb as $v) {
			$v = max(0.0, min(1.0, $v));
			$out .= sprintf('%02x', (int)round($v * 255));
		}
		return $out;
	}

	/**
	 * Convert a hex color to OKLCH.
	 * @param	string	$hex	Hex color.
	 * @return	float[]	[L, C, H]. The hue of a grey is 0.
	 */
	public static function hexToOklch(string $hex): array {
		[$l, $a, $b] = self::linearToOklab(array_map([self::class, 'toLinear'], self::hexToRgb($hex)));
		$c = sqrt($a * $a + $b * $b);
		$h = ($c < 0.000001) ? 0.0 : rad2deg(atan2($b, $a));
		if ($h < 0) {
			$h += 360;
		}
		return [$l, $c, $h];
	}

	/**
	 * Convert an OKLCH color to hex. A color outside the sRGB gamut keeps its lightness and hue;
	 * its chroma is reduced to the highest value that can be displayed.
	 * @param	float	$l	Lightness, 0..1.
	 * @param	float	$c	Chroma.
	 * @param	float	$h	Hue, in degrees.
	 * @return	string	"#rrggbb".
	 */
	public static function oklchToHex(float $l, float $c, float $h): string {
		return self::rgbToHex(array_map([self::class, 'toGamma'], self::oklchToLinear($l, self::maxChroma($l, $c, $h), $h)));
	}

	/**
	 * Highest chroma, up to the requested one, that keeps a color inside the sRGB gamut.
	 * @param	float	$l	Lightness, 0..1.
	 * @param	float	$c	Requested chroma.
	 * @param	float	$h	Hue, in degrees.
	 * @return	float	The requested chroma if it can be displayed, a lower one otherwise.
	 */
	public static function maxChroma(float $l, float $c, float $h): float {
		if (self::inGamut($l, $c, $h)) {
			return $c;
		}
		$low = 0.0;
		$high = $c;
		for ($i = 0; $i < self::GAMUT_STEPS; $i++) {
			$mid = ($low + $high) / 2;
			if (self::inGamut($l, $mid, $h)) {
				$low = $mid;
			} else {
				$high = $mid;
			}
		}
		return $low;
	}

	/**
	 * Tell whether an OKLCH color can be displayed in sRGB.
	 * @param	float	$l	Lightness, 0..1.
	 * @param	float	$c	Chroma.
	 * @param	float	$h	Hue, in degrees.
	 * @return	bool
	 */
	public static function inGamut(float $l, float $c, float $h): bool {
		foreach (self::oklchToLinear($l, $c, $h) as $v) {
			if ($v < -self::GAMUT_EPSILON || $v > 1 + self::GAMUT_EPSILON) {
				return false;
			}
		}
		return true;
	}

	/**
	 * WCAG 2 relative luminance of a hex color.
	 * @param	string	$hex	Hex color.
	 * @return	float	0 (black) to 1 (white).
	 */
	public static function luminance(string $hex): float {
		[$r, $g, $b] = array_map([self::class, 'toLinear'], self::hexToRgb($hex));
		return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
	}

	/**
	 * WCAG 2 contrast ratio between two hex colors.
	 * @param	string	$hex1	First color.
	 * @param	string	$hex2	Second color.
	 * @return	float	1 to 21.
	 */
	public static function contrast(string $hex1, string $hex2): float {
		$l1 = self::luminance($hex1);
		$l2 = self::luminance($hex2);
		return (max($l1, $l2) + 0.05) / (min($l1, $l2) + 0.05);
	}

	/**
	 * sRGB channel (gamma encoded) to linear light.
	 * @param	float	$v	Channel, 0..1.
	 * @return	float
	 */
	public static function toLinear(float $v): float {
		return ($v <= 0.04045) ? $v / 12.92 : pow(($v + 0.055) / 1.055, 2.4);
	}

	/**
	 * Linear light to sRGB channel (gamma encoded).
	 * @param	float	$v	Linear channel.
	 * @return	float
	 */
	public static function toGamma(float $v): float {
		return ($v <= 0.0031308) ? $v * 12.92 : 1.055 * pow($v, 1 / 2.4) - 0.055;
	}

	/**
	 * Linear sRGB to OKLab.
	 * @param	float[]	$rgb	Linear channels.
	 * @return	float[]	[L, a, b].
	 */
	private static function linearToOklab(array $rgb): array {
		[$r, $g, $b] = $rgb;
		$l = 0.4122214708 * $r + 0.5363325363 * $g + 0.0514459929 * $b;
		$m = 0.2119034982 * $r + 0.6806995451 * $g + 0.1073969566 * $b;
		$s = 0.0883024619 * $r + 0.2817188376 * $g + 0.6299787005 * $b;
		$l = self::cbrt($l);
		$m = self::cbrt($m);
		$s = self::cbrt($s);
		return [
			0.2104542553 * $l + 0.7936177850 * $m - 0.0040720468 * $s,
			1.9779984951 * $l - 2.4285922050 * $m + 0.4505937099 * $s,
			0.0259040371 * $l + 0.7827717662 * $m - 0.8086757660 * $s,
		];
	}

	/**
	 * OKLCH to linear sRGB (may be outside 0..1).
	 * @param	float	$lightness	Lightness.
	 * @param	float	$c	Chroma.
	 * @param	float	$h	Hue, in degrees.
	 * @return	float[]	Linear channels.
	 */
	private static function oklchToLinear(float $lightness, float $c, float $h): array {
		$a = $c * cos(deg2rad($h));
		$b = $c * sin(deg2rad($h));
		$l = $lightness + 0.3963377774 * $a + 0.2158037573 * $b;
		$m = $lightness - 0.1055613458 * $a - 0.0638541728 * $b;
		$s = $lightness - 0.0894841775 * $a - 1.2914855480 * $b;
		$l = $l * $l * $l;
		$m = $m * $m * $m;
		$s = $s * $s * $s;
		return [
			4.0767416621 * $l - 3.3077115913 * $m + 0.2309699292 * $s,
			-1.2684380046 * $l + 2.6097574011 * $m - 0.3413193965 * $s,
			-0.0041960863 * $l - 0.7034186147 * $m + 1.7076147010 * $s,
		];
	}

	/**
	 * Real cube root (also for negative numbers).
	 * @param	float	$v	Number.
	 * @return	float
	 */
	private static function cbrt(float $v): float {
		return ($v < 0) ? -pow(-$v, 1 / 3) : pow($v, 1 / 3);
	}
}
