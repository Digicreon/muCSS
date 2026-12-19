/**
 * µCSS color math: sRGB, OKLab / OKLCH conversions, gamut mapping and WCAG 2 contrast.
 *
 * JavaScript version of MuColor.php: same operations, same order, same rounding (PHP functions whose result differs
 * from the JavaScript ones are reproduced by the Php helpers below). ES module, without dependency, for Node and
 * browsers.
 *
 * Colors are handled as:
 * - hex strings: "#rrggbb" (lowercase on output);
 * - OKLCH arrays: [L, C, H], with L in 0..1, C >= 0, H in degrees (0..360).
 */

/** Error of a value given by the user (PHP: InvalidArgumentException). */
export class InvalidArgumentError extends Error {
	constructor(message) {
		super(message);
		this.name = 'InvalidArgumentError';
	}
}

/** Error of the rules or of the engine (PHP: RuntimeException). */
export class RuntimeError extends Error {
	constructor(message) {
		super(message);
		this.name = 'RuntimeError';
	}
}

/**
 * PHP functions whose JavaScript equivalent gives a different result.
 */
export class Php {
	/**
	 * PHP 8.3 round(), mode PHP_ROUND_HALF_UP (ext/standard/math.c: _php_math_round): the value is first rounded to
	 * 15 significant digits, then half away from zero.
	 * @param	{number}	value	Number.
	 * @param	{number}	places	Decimal places.
	 * @return	{number}
	 */
	static round(value, places = 0) {
		if (!Number.isFinite(value) || value === 0) {
			return value;
		}
		const precisionPlaces = 14 - Php.intlog10abs(value);
		const f1 = Php.intpow10(Math.abs(places));
		let tmp;
		if (precisionPlaces > places && precisionPlaces - 15 < places) {
			let f2 = Php.intpow10(Math.abs(precisionPlaces));
			tmp = (precisionPlaces >= 0) ? value * f2 : value / f2;
			tmp = Php.roundHelper(tmp);
			f2 = Php.intpow10(Math.abs(places - precisionPlaces));
			tmp = tmp / f2;
		} else {
			tmp = (places >= 0) ? value * f1 : value / f1;
			if (Math.abs(tmp) >= 1e15) {
				return value;
			}
		}
		tmp = Php.roundHelper(tmp);
		return (places > 0) ? tmp / f1 : tmp * f1;
	}

	/**
	 * floor(log10(abs(value))), as PHP computes it (binary search on the powers of ten).
	 * @param	{number}	value	Number.
	 * @return	{number}
	 */
	static intlog10abs(value) {
		value = Math.abs(value);
		if (value < 1e-8 || value > 1e22) {
			return Math.floor(Math.log10(value));
		}
		const values = [1e-8, 1e-7, 1e-6, 1e-5, 1e-4, 1e-3, 1e-2, 1e-1, 1e0, 1e1, 1e2, 1e3, 1e4, 1e5, 1e6, 1e7, 1e8, 1e9,
		                1e10, 1e11, 1e12, 1e13, 1e14, 1e15, 1e16, 1e17, 1e18, 1e19, 1e20, 1e21, 1e22];
		let result = 15;
		result += (value < values[result]) ? -8 : 8;
		result += (value < values[result]) ? -4 : 4;
		result += (value < values[result]) ? -2 : 2;
		result += (value < values[result]) ? -1 : 1;
		if (value < values[result]) {
			result -= 1;
		}
		return result - 8;
	}

	/**
	 * Power of ten, exact up to 1e22.
	 * @param	{number}	power	Exponent.
	 * @return	{number}
	 */
	static intpow10(power) {
		if (power < 0 || power > 22) {
			return Math.pow(10, power);
		}
		return [1e0, 1e1, 1e2, 1e3, 1e4, 1e5, 1e6, 1e7, 1e8, 1e9, 1e10, 1e11, 1e12, 1e13, 1e14, 1e15, 1e16, 1e17, 1e18,
		        1e19, 1e20, 1e21, 1e22][power];
	}

	/**
	 * Round half away from zero.
	 * @param	{number}	value	Number.
	 * @return	{number}
	 */
	static roundHelper(value) {
		return (value >= 0) ? Math.floor(value + 0.5) : Math.ceil(value - 0.5);
	}

	/**
	 * PHP fmod() (same as the JavaScript remainder operator).
	 * @param	{number}	a	Dividend.
	 * @param	{number}	b	Divisor.
	 * @return	{number}
	 */
	static fmod(a, b) {
		return a % b;
	}

	/**
	 * Key of a float in a PHP string (precision 14): two floats give the same key if they have the same 14 significant
	 * digits. Used for the caches, so that they return the same values as the PHP ones.
	 * @param	{number}	value	Number.
	 * @return	{string}
	 */
	static key(value) {
		return (value === 0) ? '0' : value.toPrecision(14);
	}

	/**
	 * PHP json_encode() of a value decoded from JSON (PHP arrays: lists as JSON arrays, other arrays as objects).
	 * @param	{*}	value	Value.
	 * @param	{boolean}	escapeSlashes	Escape "/" (PHP default; false: JSON_UNESCAPED_SLASHES).
	 * @return	{string}
	 */
	static jsonEncode(value, escapeSlashes = true) {
		if (value === null || value === undefined) {
			return 'null';
		}
		if (typeof value === 'string') {
			let out = JSON.stringify(value).replace(/[\u0080-\uffff]/g, c => '\\u' + c.charCodeAt(0).toString(16).padStart(4, '0'));
			return escapeSlashes ? out.replace(/\//g, '\\/') : out;
		}
		if (typeof value !== 'object') {
			return JSON.stringify(value);
		}
		if (Php.isList(value)) {
			return '[' + Php.values(value).map(v => Php.jsonEncode(v, escapeSlashes)).join(',') + ']';
		}
		return '{' + Object.keys(value).map(k => Php.jsonEncode(k, escapeSlashes) + ':' + Php.jsonEncode(value[k], escapeSlashes)).join(',') + '}';
	}

	/**
	 * Tell whether a decoded JSON value is a PHP list: an array, or an object whose keys are 0, 1, 2...
	 * @param	{*}	value	Value.
	 * @return	{boolean}
	 */
	static isList(value) {
		if (Array.isArray(value)) {
			return true;
		}
		if (value === null || typeof value !== 'object') {
			return false;
		}
		return Object.keys(value).every((k, i) => k === String(i));
	}

	/**
	 * Values of a list (array or object).
	 * @param	{Array|Object}	value	List.
	 * @return	{Array}
	 */
	static values(value) {
		return Array.isArray(value) ? value : Object.values(value);
	}

	/**
	 * PHP htmlspecialchars() (ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401).
	 * @param	{string}	text	Text.
	 * @return	{string}
	 */
	static htmlspecialchars(text) {
		return String(text).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/'/g, '&#039;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
	}

	/**
	 * PHP ucfirst() (ASCII letters only).
	 * @param	{string}	text	Text.
	 * @return	{string}
	 */
	static ucfirst(text) {
		return /^[a-z]/.test(text) ? text[0].toUpperCase() + text.slice(1) : text;
	}

	/**
	 * PHP wordwrap($text, $width, "\n") without cut: the lengths are counted in UTF-8 bytes, as in PHP.
	 * @param	{string}	text	Text.
	 * @param	{number}	width	Line width.
	 * @return	{string}
	 */
	static wordwrap(text, width) {
		const bytes = new TextEncoder().encode(text);
		let lastStart = 0;
		let lastSpace = 0;
		for (let current = 0; current < bytes.length; current++) {
			if (bytes[current] === 0x0a) {
				lastStart = lastSpace = current + 1;
			} else if (bytes[current] === 0x20) {
				if (current - lastStart >= width) {
					bytes[current] = 0x0a;
					lastStart = current + 1;
				}
				lastSpace = current;
			} else if (current - lastStart >= width && lastStart !== lastSpace) {
				bytes[lastSpace] = 0x0a;
				lastStart = lastSpace + 1;
			}
		}
		return new TextDecoder().decode(bytes);
	}

	/**
	 * PHP integer cast of a float (truncation), for "%d".
	 * @param	{number}	value	Number.
	 * @return	{number}
	 */
	static int(value) {
		return Math.trunc(value);
	}
}

export class MuColor {
	/** Tolerance on the linear sRGB channels when testing whether a color can be displayed. */
	static GAMUT_EPSILON = 0.000001;
	/** Number of halvings of the chroma interval when bringing a color into the sRGB gamut. */
	static GAMUT_STEPS = 32;

	/**
	 * Parse a hex color.
	 * @param	{string}	hex	Color in "#rgb" or "#rrggbb" form.
	 * @return	{number[]}	sRGB channels, 0..1.
	 * @throws	{InvalidArgumentError}	If the string is not a hex color.
	 */
	static hexToRgb(hex) {
		const m = /^#([0-9a-f]{3}|[0-9a-f]{6})$/i.exec(hex);
		if (!m) {
			throw new InvalidArgumentError(`Invalid hex color '${hex}'.`);
		}
		let h = m[1];
		if (h.length === 3) {
			h = h[0] + h[0] + h[1] + h[1] + h[2] + h[2];
		}
		return [
			parseInt(h.substring(0, 2), 16) / 255,
			parseInt(h.substring(2, 4), 16) / 255,
			parseInt(h.substring(4, 6), 16) / 255,
		];
	}

	/**
	 * Write sRGB channels as a hex color. Channels are clamped to 0..1, then rounded to 8 bits.
	 * @param	{number[]}	rgb	sRGB channels.
	 * @return	{string}	"#rrggbb".
	 */
	static rgbToHex(rgb) {
		let out = '#';
		for (let v of rgb) {
			v = Math.max(0.0, Math.min(1.0, v));
			out += Php.int(Php.round(v * 255)).toString(16).padStart(2, '0');
		}
		return out;
	}

	/**
	 * Convert a hex color to OKLCH.
	 * @param	{string}	hex	Hex color.
	 * @return	{number[]}	[L, C, H]. The hue of a grey is 0.
	 */
	static hexToOklch(hex) {
		const [l, a, b] = MuColor.linearToOklab(MuColor.hexToRgb(hex).map(MuColor.toLinear));
		const c = Math.sqrt(a * a + b * b);
		let h = (c < 0.000001) ? 0.0 : (Math.atan2(b, a) / Math.PI) * 180;
		if (h < 0) {
			h += 360;
		}
		return [l, c, h];
	}

	/**
	 * Convert an OKLCH color to hex. A color outside the sRGB gamut keeps its lightness and hue;
	 * its chroma is reduced to the highest value that can be displayed.
	 * @param	{number}	l	Lightness, 0..1.
	 * @param	{number}	c	Chroma.
	 * @param	{number}	h	Hue, in degrees.
	 * @return	{string}	"#rrggbb".
	 */
	static oklchToHex(l, c, h) {
		return MuColor.rgbToHex(MuColor.oklchToLinear(l, MuColor.maxChroma(l, c, h), h).map(MuColor.toGamma));
	}

	/**
	 * Highest chroma, up to the requested one, that keeps a color inside the sRGB gamut.
	 * @param	{number}	l	Lightness, 0..1.
	 * @param	{number}	c	Requested chroma.
	 * @param	{number}	h	Hue, in degrees.
	 * @return	{number}	The requested chroma if it can be displayed, a lower one otherwise.
	 */
	static maxChroma(l, c, h) {
		if (MuColor.inGamut(l, c, h)) {
			return c;
		}
		let low = 0.0;
		let high = c;
		for (let i = 0; i < MuColor.GAMUT_STEPS; i++) {
			const mid = (low + high) / 2;
			if (MuColor.inGamut(l, mid, h)) {
				low = mid;
			} else {
				high = mid;
			}
		}
		return low;
	}

	/**
	 * Tell whether an OKLCH color can be displayed in sRGB.
	 * @param	{number}	l	Lightness, 0..1.
	 * @param	{number}	c	Chroma.
	 * @param	{number}	h	Hue, in degrees.
	 * @return	{boolean}
	 */
	static inGamut(l, c, h) {
		for (const v of MuColor.oklchToLinear(l, c, h)) {
			if (v < -MuColor.GAMUT_EPSILON || v > 1 + MuColor.GAMUT_EPSILON) {
				return false;
			}
		}
		return true;
	}

	/**
	 * WCAG 2 relative luminance of a hex color.
	 * @param	{string}	hex	Hex color.
	 * @return	{number}	0 (black) to 1 (white).
	 */
	static luminance(hex) {
		const [r, g, b] = MuColor.hexToRgb(hex).map(MuColor.toLinear);
		return 0.2126 * r + 0.7152 * g + 0.0722 * b;
	}

	/**
	 * WCAG 2 contrast ratio between two hex colors.
	 * @param	{string}	hex1	First color.
	 * @param	{string}	hex2	Second color.
	 * @return	{number}	1 to 21.
	 */
	static contrast(hex1, hex2) {
		const l1 = MuColor.luminance(hex1);
		const l2 = MuColor.luminance(hex2);
		return (Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05);
	}

	/**
	 * sRGB channel (gamma encoded) to linear light.
	 * @param	{number}	v	Channel, 0..1.
	 * @return	{number}
	 */
	static toLinear(v) {
		return (v <= 0.04045) ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
	}

	/**
	 * Linear light to sRGB channel (gamma encoded).
	 * @param	{number}	v	Linear channel.
	 * @return	{number}
	 */
	static toGamma(v) {
		return (v <= 0.0031308) ? v * 12.92 : 1.055 * Math.pow(v, 1 / 2.4) - 0.055;
	}

	/**
	 * Linear sRGB to OKLab.
	 * @param	{number[]}	rgb	Linear channels.
	 * @return	{number[]}	[L, a, b].
	 */
	static linearToOklab(rgb) {
		const [r, g, b] = rgb;
		let l = 0.4122214708 * r + 0.5363325363 * g + 0.0514459929 * b;
		let m = 0.2119034982 * r + 0.6806995451 * g + 0.1073969566 * b;
		let s = 0.0883024619 * r + 0.2817188376 * g + 0.6299787005 * b;
		l = MuColor.cbrt(l);
		m = MuColor.cbrt(m);
		s = MuColor.cbrt(s);
		return [
			0.2104542553 * l + 0.7936177850 * m - 0.0040720468 * s,
			1.9779984951 * l - 2.4285922050 * m + 0.4505937099 * s,
			0.0259040371 * l + 0.7827717662 * m - 0.8086757660 * s,
		];
	}

	/**
	 * OKLCH to linear sRGB (may be outside 0..1).
	 * @param	{number}	lightness	Lightness.
	 * @param	{number}	c	Chroma.
	 * @param	{number}	h	Hue, in degrees.
	 * @return	{number[]}	Linear channels.
	 */
	static oklchToLinear(lightness, c, h) {
		const a = c * Math.cos((h / 180.0) * Math.PI);
		const b = c * Math.sin((h / 180.0) * Math.PI);
		let l = lightness + 0.3963377774 * a + 0.2158037573 * b;
		let m = lightness - 0.1055613458 * a - 0.0638541728 * b;
		let s = lightness - 0.0894841775 * a - 1.2914855480 * b;
		l = l * l * l;
		m = m * m * m;
		s = s * s * s;
		return [
			4.0767416621 * l - 3.3077115913 * m + 0.2309699292 * s,
			-1.2684380046 * l + 2.6097574011 * m - 0.3413193965 * s,
			-0.0041960863 * l - 0.7034186147 * m + 1.7076147010 * s,
		];
	}

	/**
	 * Real cube root (also for negative numbers).
	 * @param	{number}	v	Number.
	 * @return	{number}
	 */
	static cbrt(v) {
		return (v < 0) ? -Math.pow(-v, 1 / 3) : Math.pow(v, 1 / 3);
	}
}
