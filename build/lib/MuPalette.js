/**
 * µCSS palette: 20 color families of 19 shades (50 to 950), computed from the rules of build/mu.rules.json.
 *
 * JavaScript version of MuPalette.php: same operations, same order. The rules are given as JSON text or as the decoded
 * object (no file access, so that the module also works in browsers).
 *
 * Every shade number has the same lightness in all families, and a family keeps a single hue. The chroma of a shade is
 * the highest chroma that can be displayed (sRGB) at this lightness and hue, times the family intensity, times the
 * shade intensity: vivid families stay vivid on every shade, the lightest and darkest shades are a little softer.
 *
 * The shades must be listed in increasing order in the rules (JavaScript objects list integer keys in increasing order,
 * whatever their order in the file).
 */
import { MuColor, Php, RuntimeError } from './MuColor.js';

/** Maximum chroma by lightness and hue (cache of chromaAt()). */
const maxCache = new Map();

export class MuPalette {
	/**
	 * Read the palette rules.
	 * @param	{string|Object}	json	Content of the rules file (text, or decoded object).
	 * @param	{string}	file	Name of the rules file, for the error messages.
	 * @return	{Object}	The "palette" part of the rules: {shades: {...}, families: {...}}.
	 * @throws	{RuntimeError}	If the rules are not valid.
	 */
	static readRules(json, file = 'mu.rules.json') {
		let rules = json;
		if (typeof json === 'string') {
			try {
				rules = JSON.parse(json);
			} catch (e) {
				rules = null;
			}
		}
		const palette = MuPalette.isObject(rules) ? rules.palette : null;
		if (!MuPalette.isObject(palette) || !MuPalette.isObject(palette.shades) || !MuPalette.isObject(palette.families)) {
			throw new RuntimeError(`'${file}' has no valid 'palette' section.`);
		}
		for (const [shade, def] of Object.entries(palette.shades)) {
			if (!/^(0|-?[1-9][0-9]*)$/.test(shade) || !MuPalette.isObject(def) || !MuPalette.isRatio(def.lightness) || !MuPalette.isRatio(def.intensity)) {
				throw new RuntimeError(`'${file}': invalid shade '${shade}'.`);
			}
		}
		for (const [family, def] of Object.entries(palette.families)) {
			if (!/^[a-z]+$/.test(family) || !MuPalette.isObject(def) || !MuPalette.isNumber(def.hue)
			    || def.hue < 0 || def.hue >= 360 || !MuPalette.isRatio(def.intensity)) {
				throw new RuntimeError(`'${file}': invalid family '${family}'.`);
			}
		}
		return palette;
	}

	/**
	 * Compute the palette.
	 * @param	{Object}	rules	Palette rules, as returned by readRules().
	 * @return	{Object}	Hex colors, indexed by family name, then by shade number.
	 */
	static compute(rules) {
		const palette = {};
		for (const [family, def] of Object.entries(rules.families)) {
			palette[family] = {};
			for (const [shade, shadeDef] of Object.entries(rules.shades)) {
				const l = shadeDef.lightness;
				const c = MuColor.maxChroma(l, 1, def.hue) * def.intensity * shadeDef.intensity;
				palette[family][shade] = MuColor.oklchToHex(l, c, def.hue);
			}
		}
		return palette;
	}

	/**
	 * Write the palette as CSS: a variable per shade (--mu-color-{family}-{shade}), then text, background and border
	 * classes (.c-*, .bg-*, .border-*). A background class takes white or black text, whichever contrasts most.
	 * The colors do not change with the light or dark mode.
	 * @param	{Object}	palette	Palette, as returned by compute().
	 * @return	{string}
	 */
	static css(palette) {
		let vars = '', c = '', bg = '', border = '';
		for (const [family, shades] of Object.entries(palette)) {
			vars += `\t/* ${family} */\n`;
			for (const [shade, hex] of Object.entries(shades)) {
				const name = `${family}-${shade}`;
				const text = (MuColor.contrast(hex, '#fff') >= MuColor.contrast(hex, '#000')) ? '#fff' : '#000';
				vars += `\t--mu-color-${name}: ${hex};\n`;
				c += `.c-${name} { color: var(--mu-color-${name}); }\n`;
				bg += `.bg-${name} { background-color: var(--mu-color-${name}); color: ${text}; }\n`;
				border += `.border-${name} { border-color: var(--mu-color-${name}); }\n`;
			}
		}
		const families = Object.values(palette);
		return `/* Palette: ${families.length} families of ${Object.keys(families[0]).length} shades, the same in light and dark modes. */\n`
		       + `:root {\n${vars}}\n\n/* Text color */\n${c}\n/* Background color, with a readable text color */\n${bg}\n/* Border color */\n${border}`;
	}

	/**
	 * Chroma of a family at any lightness: the shade intensity is interpolated between the two nearest shades.
	 * At the lightness of a shade, it gives the chroma of that shade.
	 * @param	{Object}	rules	Palette rules, as returned by readRules().
	 * @param	{number}	hue	Hue of the family, in degrees.
	 * @param	{number}	intensity	Intensity of the family.
	 * @param	{number}	l	Lightness, 0..1.
	 * @return	{number}
	 */
	static chromaAt(rules, hue, intensity, l) {
		const key = Php.key(l) + '|' + Php.key(hue);
		if (!maxCache.has(key)) {
			maxCache.set(key, MuColor.maxChroma(l, 1, hue));
		}
		return maxCache.get(key) * intensity * MuPalette.shadeIntensity(rules.shades, l);
	}

	/**
	 * Shade intensity at any lightness, interpolated between the two nearest shades (the nearest one beyond the ends).
	 * @param	{Object}	shades	Shade rules.
	 * @param	{number}	l	Lightness, 0..1.
	 * @return	{number}
	 */
	static shadeIntensity(shades, l) {
		// nearest shades below and above
		let below = null;
		let above = null;
		for (const shade of Object.values(shades)) {
			if (shade.lightness <= l && (below === null || shade.lightness > below.lightness)) {
				below = shade;
			}
			if (shade.lightness >= l && (above === null || shade.lightness < above.lightness)) {
				above = shade;
			}
		}
		if (below === null || above === null || below.lightness == above.lightness) {
			return (below ?? above).intensity;
		}
		const t = (l - below.lightness) / (above.lightness - below.lightness);
		return below.intensity + t * (above.intensity - below.intensity);
	}

	/**
	 * Tell whether a JSON value is an object (PHP: an array).
	 * @param	{*}	v	Value.
	 * @return	{boolean}
	 */
	static isObject(v) {
		return v !== null && typeof v === 'object';
	}

	/**
	 * Tell whether a JSON value is a number.
	 * @param	{*}	v	Value.
	 * @return	{boolean}
	 */
	static isNumber(v) {
		return typeof v === 'number';
	}

	/**
	 * Tell whether a JSON value is a number between 0 and 1.
	 * @param	{*}	v	Value.
	 * @return	{boolean}
	 */
	static isRatio(v) {
		return MuPalette.isNumber(v) && v >= 0 && v <= 1;
	}
}
